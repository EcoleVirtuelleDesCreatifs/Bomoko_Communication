<?php

namespace App\Support\Veille;

use App\Mail\TenderDigestMail;
use App\Models\Tender;
use App\Models\TenderRun;
use App\Models\TenderSource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Déroulement de la veille : un passage lit les sources une par une, puis envoie la liste.
 * Il avance par étapes courtes, déclenchées par la tâche planifiée, par les visites du site ou par le bouton du tableau de bord.
 */
class Runner
{
    /** Nombre d'avis détaillés dans l'e-mail. */
    public const MAIL_MAX = 40;

    public static function current(): ?TenderRun
    {
        return TenderRun::whereNull('finished_at')->latest('id')->first();
    }

    public static function start(string $trigger): TenderRun
    {
        $ids = TenderSource::where('is_active', true)->where('type', '!=', 'manual')->orderBy('position')->get()
            ->reject(fn ($s) => $trigger !== 'manual' && $s->resting())->pluck('id')->values()->all();
        return TenderRun::create(['trigger' => $trigger, 'pending' => $ids, 'total' => count($ids)]);
    }

    /** Lit la source suivante ; termine le passage s'il n'en reste plus. Rend null si une autre étape est en cours. */
    public static function step(TenderRun $run): ?TenderRun
    {
        $lock = Cache::lock('veille.step', 180);
        if (!$lock->get()) {
            return null;
        }
        try {
            $run->refresh();
            if ($run->finished_at) {
                return $run;
            }
            @set_time_limit(170);
            $pending = $run->pending;
            if ($id = array_shift($pending)) {
                $run->update(['pending' => $pending]);          // d'abord retirée : une source qui échoue ne bloque pas les autres
                if ($source = TenderSource::find($id)) {
                    [$found, $new] = self::read($source);
                    $run->found += $found;
                    $run->created += $new;
                    $run->failed += $source->last_status === 'error' ? 1 : 0;
                    $run->save();
                }
            }
            if (!$run->pending) {
                self::finish($run);
            }
            return $run;
        } finally {
            $lock->release();
        }
    }

    /** @return array{0: int, 1: int} avis lus, avis nouveaux */
    public static function read(TenderSource $source): array
    {
        $found = $new = 0;
        try {
            $items = Collector::collect($source);
            [$found, $new] = [count($items), self::store($source, $items)];
            [$status, $message] = match (true) {
                $found > 0 => ['ok', null],
                Collector::$raw === 0 && $source->type === 'page' => ['blind', 'Page lue, mais aucun avis reconnu : liste vide, ou visible seulement dans un navigateur.'],
                default => ['empty', 'Aucun avis ouvert dans vos pays lors du dernier passage.'],
            };
        } catch (SourceException $e) {
            [$status, $message] = ['error', $e->getMessage()];
        } catch (\Throwable $e) {
            Log::error("Veille, source {$source->name} : " . $e->getMessage());
            [$status, $message] = ['error', 'Erreur pendant la lecture : le détail est dans le journal du site.'];
        }
        $source->update(['last_run_at' => now(), 'last_status' => $status, 'last_message' => $message ? Str::limit($message, 250) : null, 'last_count' => $found,
            'fails' => $status === 'error' ? $source->fails + 1 : 0, 'last_ok_at' => $status === 'ok' ? now() : $source->last_ok_at]);
        return [$found, $new];
    }

    /** Ajoute les avis nouveaux ; met à jour la date limite et la note de ceux déjà connus. */
    private static function store(TenderSource $source, array $items): int
    {
        $scorer = new Scorer();
        $new = 0;
        foreach (array_chunk($items, 200, true) as $chunk) {
            $known = Tender::whereIn('hash', array_keys($chunk))->get()->keyBy('hash');
            foreach ($chunk as $hash => $item) {
                $rate = $scorer->rate($item['title'], trim($item['summary'] . ' ' . $item['category']), $item['country']);
                if ($t = $known[$hash] ?? null) {
                    $t->update($rate + ['last_seen_at' => now(), 'deadline_at' => $item['deadline_at'] ?? $t->deadline_at?->toDateString(), 'published_at' => $item['published_at'] ?? $t->published_at?->toDateString()]);
                    continue;
                }
                Tender::create($item + $rate + ['hash' => $hash, 'tender_source_id' => $source->id, 'last_seen_at' => now()]);
                Issuer::record($item['buyer'], $item['country'], $source);
                $new++;
            }
        }
        return $new;
    }

    /** Recalcule toutes les notes après un changement de mots-clés. */
    public static function rescore(): void
    {
        $scorer = new Scorer();
        Tender::open()->chunkById(300, fn ($rows) => $rows->each(fn ($t) => $t->update($scorer->rate($t->title, trim($t->summary . ' ' . $t->category), $t->country))));
    }

    private static function finish(TenderRun $run): void
    {
        $run->update(['finished_at' => now()]);
        // Ménage : avis clos depuis deux mois, ou plus vus depuis trois mois, sauf ceux retenus
        Tender::where('status', '!=', 'kept')->where(fn ($q) => $q->where('deadline_at', '<', today()->subDays(60)->toDateString())->orWhere('last_seen_at', '<', now()->subDays(90)))->delete();
        TenderRun::where('created_at', '<', now()->subYear())->delete();
        if ($run->trigger === 'auto') {
            self::mail($run);
        } else {
            self::alert($run);
        }
        self::remind();
    }

    /** Nouvelles offres prioritaires, envoyées dès la fin de la recherche ; chacune une seule fois. */
    public static function alert(?TenderRun $run = null): void
    {
        if (Config::get('alert') !== '1' || !Config::enabled() || (in_array(config('mail.default'), ['log', 'array'], true) && !app()->runningUnitTests())) {
            return;
        }
        $tenders = Tender::open()->notices()->with('source')->where('status', 'new')->whereNull('alerted_at')->whereNull('emailed_at')->where('score', '>=', Config::alertScore())
            ->orderByDesc('score')->orderByRaw('deadline_at is null')->orderBy('deadline_at')->get();
        if ($tenders->isEmpty()) {
            return;
        }
        $sent = 0;
        foreach (Config::emails() as $address) {
            try {
                Mail::to($address)->send(new TenderDigestMail($tenders, alert: true));
                $sent++;
            } catch (\Throwable $e) {
                Log::error("Veille, alerte non envoyée à {$address} : " . $e->getMessage());
            }
        }
        if ($sent) {
            Tender::whereIn('id', $tenders->pluck('id'))->update(['alerted_at' => now()]);
            self::log($run, true, $tenders->count(), 'Alerte : ' . $tenders->count() . ' offre(s) prioritaire(s).');
        } else {
            self::log($run, false, null, "L'alerte n'a pas pu partir : vérifiez les réglages MAIL_… du fichier .env.");
        }
    }

    /** Offres retenues à rendre dans trois jours au plus : un seul rappel par offre. */
    public static function remind(): void
    {
        if (Config::get('remind') !== '1' || !Config::enabled() || (in_array(config('mail.default'), ['log', 'array'], true) && !app()->runningUnitTests())) {
            return;
        }
        $tenders = Tender::notices()->with('source')->where('status', 'kept')->whereNull('reminded_at')->whereDate('deadline_at', '>=', today())->whereDate('deadline_at', '<=', today()->addDays(3))->orderBy('deadline_at')->get();
        if ($tenders->isEmpty()) {
            return;
        }
        $sent = 0;
        foreach (Config::emails() as $address) {
            try {
                Mail::to($address)->send(new TenderDigestMail($tenders, alert: true, reminder: true));
                $sent++;
            } catch (\Throwable $e) {
                Log::error("Veille, rappel non envoyé à {$address} : " . $e->getMessage());
            }
        }
        if ($sent) {
            Tender::whereIn('id', $tenders->pluck('id'))->update(['reminded_at' => now()]);
        }
    }

    /** Avis pertinents, ouverts et jamais envoyés ; avec $all, ceux déjà envoyés aussi. */
    public static function fresh(bool $all = false): Collection
    {
        return Tender::open()->notices()->with('source')->when(!$all, fn ($q) => $q->whereNull('emailed_at'))->where('status', '!=', 'dismissed')->where('score', '>=', Config::minScore())
            ->orderByDesc('score')->orderByRaw('deadline_at is null')->orderBy('deadline_at')->get();
    }

    /** Envoie la liste ; rend le texte à afficher. */
    public static function mail(?TenderRun $run = null, bool $all = false): array
    {
        $tenders = self::fresh($all);
        $to = Config::emails();
        if ($tenders->isEmpty() && ($run === null || Config::get('empty_mail') !== '1')) {
            return self::log($run, true, 0, 'Aucune nouvelle offre à envoyer.');
        }
        if (in_array(config('mail.default'), ['log', 'array'], true) && !app()->runningUnitTests()) {
            return self::log($run, false, null, "La liste n'est pas partie : la messagerie du site n'est pas configurée (MAIL_MAILER dans .env).");
        }
        $failed = [];
        foreach ($to as $address) {
            try {
                Mail::to($address)->send(new TenderDigestMail($tenders, TenderSource::where('is_active', true)->where('last_status', 'error')->pluck('name')->all(), $all));
            } catch (\Throwable $e) {
                Log::error("Veille, e-mail non envoyé à {$address} : " . $e->getMessage());
                $failed[] = $address;
            }
        }
        if (count($failed) === count($to)) {
            return self::log($run, false, null, "La liste n'a pas pu être envoyée : vérifiez les réglages MAIL_… du fichier .env.");
        }
        Tender::whereIn('id', $tenders->pluck('id'))->update(['emailed_at' => now()]);
        return self::log($run, true, $tenders->count(), $tenders->count() . ' offre(s) envoyée(s) à ' . implode(', ', array_diff($to, $failed)) . ($failed ? '. Échec pour ' . implode(', ', $failed) : '') . '.');
    }

    private static function log(?TenderRun $run, bool $ok, ?int $sent, string $message): array
    {
        $run?->update(['sent' => $sent, 'message' => Str::limit($message, 250)]);
        return [$ok, $message];
    }

    /** Dernière échéance prévue (jour et heure réglés), passée ou présente. */
    public static function slot(?Carbon $now = null): Carbon
    {
        $now ??= now();
        $slot = $now->copy()->startOfWeek(Carbon::MONDAY)->addDays((int) Config::get('day') - 1)->setTime((int) Config::get('hour'), 0);
        return $slot->gt($now) ? $slot->subWeek() : $slot;
    }

    public static function next(): Carbon
    {
        return self::slot()->copy()->addWeek();
    }

    public static function due(): bool
    {
        if (!Config::enabled()) {
            return false;
        }
        $last = TenderRun::where('trigger', 'auto')->max('created_at') ?? TenderSource::min('created_at');
        return $last !== null && Carbon::parse($last)->lt(self::slot());
    }

    /** Recherche automatique : délai réglé écoulé depuis le début du dernier passage, à dix minutes près (la tâche planifiée tourne à heure fixe). */
    public static function searchDue(): bool
    {
        $every = (int) Config::get('every');
        if (!Config::enabled() || $every < 1) {
            return false;
        }
        $last = TenderRun::whereNotNull('finished_at')->max('created_at');
        return $last === null || Carbon::parse($last)->lte(now()->subHours($every)->addMinutes(10));
    }

    /** Passage en cours ou, si le moment est venu, nouveau passage automatique ; sinon rien. */
    public static function automatic(): ?TenderRun
    {
        if ($run = self::current()) {
            return $run;
        }
        $trigger = self::due() ? 'auto' : (self::searchDue() ? 'search' : null);
        return $trigger ? (Cache::lock('veille.start', 10)->get(fn () => self::current() ?? self::start($trigger)) ?: null) : null;
    }

    /** Offres pertinentes arrivées depuis une date. */
    public static function since(?Carbon $date): int
    {
        return Tender::open()->notices()->where('status', 'new')->where('score', '>=', Config::minScore())->when($date, fn ($q) => $q->where('created_at', '>', $date))->count();
    }

    /** Dernière visite de la liste par un utilisateur : [visite précédente, visite en cours]. */
    public static function visits(int $user): array
    {
        return array_map(fn ($d) => $d ? Carbon::parse($d) : now()->subDays(7), Cache::get("veille.vu.{$user}", [null, null]));
    }

    /** Une visite dure 30 minutes : filtrer ou changer de page n'efface pas les mentions « Nouveau ». */
    public static function visit(int $user): Carbon
    {
        [$before, $at] = self::visits($user);
        if ($at->lt(now()->subMinutes(30))) {
            $before = $at;
        }
        Cache::forever("veille.vu.{$user}", [$before->toDateTimeString(), now()->toDateTimeString()]);
        return $before;
    }

    /** Passage complet (tâche planifiée). */
    public static function all(string $trigger): TenderRun
    {
        $run = self::current() ?? self::start($trigger);
        for ($i = 0; !$run->finished_at && $i < 400; $i++) {
            if (self::step($run) === null) {
                sleep(3);                                       // une étape est déjà en cours ailleurs
            }
            $run->refresh();
        }
        return $run;
    }

    /** Après l'envoi d'une page du site : avance la veille si l'échéance est passée, sans tâche planifiée. */
    public static function tick(): void
    {
        if (!Cache::add('veille.tick', 1, 60)) {
            return;                                             // au plus une vérification par minute
        }
        $run = self::current();
        if (!$run && !self::due() && !self::searchDue()) {
            return;
        }
        if ($run && $run->trigger === 'manual' && $run->updated_at->gt(now()->subMinutes(5))) {
            return;                                             // conduit par le bouton du tableau de bord
        }
        ignore_user_abort(true);
        if (!$run ??= self::automatic()) {
            return;
        }
        $stop = microtime(true) + 45;
        while (!$run->finished_at && microtime(true) < $stop && self::step($run)) {
            $run->refresh();
        }
    }
}
