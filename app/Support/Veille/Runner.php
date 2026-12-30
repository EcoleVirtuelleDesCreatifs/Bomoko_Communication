<?php

namespace App\Support\Veille;

use App\Mail\RadarNoteMail;
use App\Mail\TenderDigestMail;
use App\Models\RadarAsset;
use App\Models\Tender;
use App\Models\TenderBid;
use App\Models\TenderEvent;
use App\Models\TenderPublication;
use App\Models\TenderRun;
use App\Models\TenderSource;
use App\Models\TenderSourceCheck;
use App\Models\TenderTask;
use Illuminate\Support\Arr;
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
        $ids = TenderSource::where('is_active', true)->whereNotIn('type', ['manual', 'internal'])->orderBy('position')->get()
            ->sortBy('priority')->reject(fn ($s) => $trigger !== 'manual' && $s->resting())->pluck('id')->values()->all();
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
                    $run->failed += in_array($source->last_status, ['error', 'restricted'], true) ? 1 : 0;
                    $run->save();
                    // Alerte sans attendre la fin, sauf tout premier passage : ses offres partent en un seul message
                    if ($new && $run->trigger === 'search' && TenderRun::whereNotNull('finished_at')->exists()) {
                        self::alert($run);
                    }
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
        $start = microtime(true);
        try {
            $items = Collector::collect($source);
            $signals = Collector::$signals;
            [$found, $new] = [count($items), self::store($source, $items)];
            self::signals($source, $signals);
            [$status, $message] = self::health($source, $found);
        } catch (SourceException $e) {
            [$status, $message] = [$e->restricted ? 'restricted' : 'error', $e->getMessage()];
        } catch (\Throwable $e) {
            Log::error("Veille, source {$source->name} : " . $e->getMessage());
            [$status, $message] = ['error', 'Erreur pendant la lecture : le détail est dans le journal du site.'];
        }
        $bad = in_array($status, ['error', 'restricted'], true);
        $source->update(['last_run_at' => now(), 'last_status' => $status, 'last_message' => $message ? Str::limit($message, 250) : null, 'last_count' => $found,
            'fails' => $bad ? $source->fails + 1 : 0, 'last_ok_at' => in_array($status, ['ok', 'partial', 'empty'], true) ? now() : $source->last_ok_at]);
        $source->checks()->create(['status' => $status, 'found' => $found, 'created' => $new, 'full' => !$bad && !Collector::$quick, 'ms' => (int) round((microtime(true) - $start) * 1000), 'message' => $message ? Str::limit($message, 240) : null]);
        return [$found, $new];
    }

    /** Une page qui répond ne prouve pas que la lecture fonctionne : contenu, volume habituel et fin de liste sont contrôlés. */
    private static function health(TenderSource $source, int $found): array
    {
        if ($found === 0 && Collector::$raw === 0 && $source->type === 'page' && !Collector::$empty) {
            return ['blind', 'Page lue, mais aucun avis reconnu : liste vide, ou visible seulement dans un navigateur.'];
        }
        $usual = Collector::$quick ? 0 : (float) $source->checks()->where('full', true)->whereIn('status', ['ok', 'partial'])->latest('id')->take(10)->pluck('found')->avg();
        return match (true) {
            $usual >= 8 && $found < $usual * 0.3 => ['odd', "{$found} avis lus, contre " . round($usual) . ' en moyenne : à vérifier sur le site.'],
            $found > 0 && Collector::$partial => ['partial', 'Liste lue en partie : le site est lent ou une page suivante ne répond pas.'],
            $found > 0 => ['ok', null],
            Collector::$empty => ['empty', 'Le site indique qu\'aucun marché n\'est en cours.'],
            default => ['empty', 'Aucun avis ouvert dans vos pays lors du dernier passage.'],
        };
    }

    /** Ajoute les avis nouveaux ; pour ceux déjà connus, met à jour la fiche et garde la trace des changements. */
    private static function store(TenderSource $source, array $items): int
    {
        $scorer = new Scorer();
        $new = 0;
        foreach (array_chunk($items, 200, true) as $chunk) {
            $known = Tender::whereIn('hash', array_keys($chunk))->get()->keyBy('hash');
            $seen = TenderPublication::with('tender')->whereIn('hash', array_keys($chunk))->get()->groupBy('hash');
            foreach ($chunk as $hash => $item) {
                $t = $known[$hash] ?? ($seen[$hash] ?? null)?->first()?->tender;
                $t = $t?->merged_into ? (Tender::find($t->merged_into) ?? $t) : $t;
                $notice = $item['kind'] === 'notice';
                $change = !$t && $notice && Notice::isChange($item['title']) ? Matcher::origin($item) : null;
                $t ??= $change ?? ($notice ? Matcher::find($item, $source) : null);
                if ($t) {
                    $pub = ($seen[$hash] ?? collect())->firstWhere('tender_source_id', $source->id);
                    self::refresh($t, $item, $hash, $source, $scorer, $pub, (bool) $change);
                    continue;
                }
                $data = Arr::except($item, 'codes');
                $t = Tender::create($data + self::rate($scorer, $item) + ['hash' => $hash, 'tender_source_id' => $source->id, 'last_seen_at' => now(), 'eligibility' => $item['candidate'] === 'individual' ? 'no' : 'confirm']);
                $t->publications()->create(['tender_source_id' => $source->id, 'hash' => $hash, 'url' => $item['url'], 'reference' => $item['reference'], 'deadline_at' => $item['deadline_at'], 'last_seen_at' => now()]);
                if ($notice) {
                    Issuer::record($item['buyer'], $item['country'], $source);
                }
                $new++;
            }
        }
        return $new;
    }

    /** Pertinence d'un avis lu : intitulé, descriptif, lots et codes de nomenclature. */
    private static function rate(Scorer $scorer, array $item): array
    {
        return $scorer->rate($item['title'], trim($item['summary'] . '. ' . $item['category'] . '. ' . implode('. ', array_column($item['lots'] ?? [], 'title')), '. '), $item['codes'] ?? null);
    }

    /** Fiche déjà connue : la source d'origine ou un rectificatif fait foi ; un autre site complète, ou signale une divergence. */
    private static function refresh(Tender $t, array $item, string $hash, TenderSource $source, Scorer $scorer, ?TenderPublication $pub, bool $change): void
    {
        $main = $change || $t->tender_source_id === $source->id;
        $set = ['last_seen_at' => now()];
        foreach (['reference', 'buyer', 'summary', 'category', 'budget', 'currency', 'lots', 'deadline_time', 'published_at'] as $k) {
            if ($t->$k === null && ($item[$k] ?? null) !== null) {
                $set[$k] = $item[$k];
            }
        }
        [$old, $now] = [$t->deadline_at?->toDateString(), $item['deadline_at']];
        if ($now && $now !== $old) {
            if ($main || !$old) {
                $set['deadline_at'] = $now;
                if ($old && $old < today()->toDateString() && !in_array($t->official, Tender::ENDED, true)) {
                    $set['official'] = 'relaunched';
                }
                $t->log('version', $old ? 'Date limite modifiée : ' . self::day($old) . ' → ' . self::day($now) . '.' : 'Date limite précisée : ' . self::day($now) . '.', ['field' => 'deadline_at', 'old' => $old, 'new' => $now, 'source' => $source->name, 'url' => $item['url']]);
            } elseif ($pub?->deadline_at?->toDateString() !== $now) {
                $t->log('version', "Date différente sur {$source->name} : " . self::day($now) . ', au lieu de ' . self::day($old) . '. À vérifier dans le dossier officiel.', ['field' => 'divergence', 'old' => $old, 'new' => $now, 'source' => $source->name, 'url' => $item['url']]);
            }
        }
        if ($main && !$change && $item['url'] !== $t->url) {
            $set['url'] = $item['url'];
        }
        $t->fill($set);
        if (!$t->locked && $t->kind !== 'news') {
            $t->fill(self::rate($scorer, ['title' => $t->title, 'summary' => $t->summary, 'category' => $t->category, 'lots' => $t->lots, 'codes' => $item['codes'] ?? null]));
        }
        $t->save();
        TenderPublication::updateOrCreate(['hash' => $hash, 'tender_source_id' => $source->id], ['tender_id' => $t->id, 'url' => $item['url'], 'reference' => $item['reference'], 'deadline_at' => $now, 'last_seen_at' => now()]);
    }

    private static function day(string $date): string
    {
        return Carbon::parse($date)->format('d/m/Y');
    }

    /** Plans et avis généraux : futures opportunités. Annulations et résultats : statut du marché d'origine, si on le reconnaît. */
    private static function signals(TenderSource $source, array $signals): void
    {
        $future = [];
        foreach ($signals as $s) {
            if ($s['nature'] === 'forecast') {
                $future[Collector::hash($s)] ??= Arr::except($s, 'nature');
                continue;
            }
            $state = $s['nature'] === 'cancel' ? 'cancelled' : 'awarded';
            $t = Matcher::origin($s);
            if ($t && $t->official !== $state) {
                $t->update(['official' => $state]);
                $t->log('official', $state === 'cancelled' ? 'Marché annoncé annulé ou infructueux.' : 'Résultat ou attribution publié.', ['new' => $state, 'source' => $source->name, 'url' => $s['url']]);
            }
        }
        self::store($source, $future);
    }

    /** Reclasse les avis en cours après un changement du catalogue ; un classement choisi par une personne est gardé. */
    public static function rescore(): void
    {
        $scorer = new Scorer();
        Tender::whereIn('kind', ['notice', 'forecast'])->where(fn ($q) => $q->open()->orWhere('status', 'kept'))->chunkById(300, fn ($rows) => $rows->each(function ($t) use ($scorer) {
            $t->update($scorer->rate($t->title, trim($t->summary . '. ' . $t->category . '. ' . implode('. ', array_column($t->lots ?? [], 'title')), '. '), null, $t->locked ? $t->relevance : null));
        }));
    }

    private static function finish(TenderRun $run): void
    {
        $run->update(['finished_at' => now()]);
        // Ménage : avis clos depuis deux mois, ou plus vus depuis trois mois, sauf ceux retenus
        Tender::where('status', '!=', 'kept')->where(fn ($q) => $q->where('deadline_at', '<', today()->subDays(60)->toDateString())->orWhere('last_seen_at', '<', now()->subDays(90)))->delete();
        TenderRun::where('created_at', '<', now()->subYear())->delete();
        TenderSourceCheck::where('created_at', '<', now()->subDays(30))->delete();
        if ($run->trigger === 'auto') {
            self::mail($run);
        } else {
            self::alert($run);
        }
        self::changes();
        self::remind();
    }

    /** Nouvelles offres prioritaires : une expertise validée, une note suffisante et aucune condition éliminatoire. */
    public static function alert(?TenderRun $run = null): void
    {
        if (Config::get('alert') !== '1') {
            return;
        }
        $tenders = Tender::open()->notices()->targeted()->with('source')->where('status', 'new')->where('eligibility', '!=', 'no')->whereNull('alerted_at')->whereNull('emailed_at')->where('score', '>=', Config::alertScore())
            ->orderByDesc('score')->orderByRaw('deadline_at is null')->orderBy('deadline_at')->get();
        if ($tenders->isEmpty() || !Notifier::possible()) {
            return;
        }
        $done = Notifier::send('new', $tenders, fn ($t) => $t->id, fn ($due) => new TenderDigestMail($due, alert: true));
        if ($done->isNotEmpty()) {
            Tender::whereIn('id', $done->pluck('id'))->update(['alerted_at' => now()]);
            self::log($run, true, $done->count(), 'Alerte : ' . $done->count() . ' offre(s) prioritaire(s).');
        } else {
            self::log($run, false, null, "L'alerte n'a pas pu partir : vérifiez les réglages MAIL_… du fichier .env.");
        }
    }

    /** Changement de date, annulation ou relance sur une offre retenue ou déjà annoncée. */
    public static function changes(): void
    {
        $events = TenderEvent::with('tender.source')->whereIn('type', ['version', 'official'])->where('created_at', '>=', now()->subDays(3))->oldest('id')->get()
            ->filter(fn ($e) => ($e->data['field'] ?? '') !== 'deadline_at' || $e->data['old'])->filter(fn ($e) => $e->tender && $e->tender->status !== 'dismissed' && ($e->tender->status === 'kept' || $e->tender->alerted_at));
        Notifier::send('change', $events->values(), fn ($e) => $e->id, function ($due) {
            $tenders = $due->pluck('tender')->unique('id')->values();
            return new TenderDigestMail($tenders, alert: true, notes: $due->groupBy('tender_id')->map(fn ($g) => $g->pluck('body')->implode(' '))->all());
        });
    }

    /** Offres retenues : un rappel par palier (30, 15, 7, 3 et 1 jours). Une nouvelle date limite relance les paliers. */
    public static function remind(): void
    {
        if (Config::get('remind') === '1') {
            $steps = Config::reminders();
            $step = function ($t) use ($steps) {
                $d = $t->daysLeft();
                $hit = array_values(array_filter($steps, fn ($s) => $d <= $s && $d >= max(0, $s - 2)));
                return $hit ? min($hit) : null;
            };
            $tenders = Tender::notices()->open()->with('source')->where('status', 'kept')->whereDoesntHave('bid', fn ($q) => $q->whereNotIn('stage', TenderBid::ACTIVE))
                ->whereDate('deadline_at', '>=', today())->whereDate('deadline_at', '<=', today()->addDays(max($steps ?: [0])))->orderBy('deadline_at')->get()->filter(fn ($t) => $step($t) !== null)->values();
            Notifier::send('remind', $tenders, fn ($t) => $t->id . '|' . $t->deadline_at->toDateString() . '|' . $step($t), fn ($due) => new TenderDigestMail($due, alert: true, reminder: true));
        }
        // Tâches du jour ou en retard, à leur responsable
        TenderTask::with(['owner', 'tender'])->whereNull('done_at')->whereNotNull('owner_id')->whereDate('due_at', '<=', today()->addDay())->get()->groupBy('owner_id')->each(function ($tasks) {
            if ($tasks[0]->owner?->is_active) {
                Notifier::send('task', $tasks->values(), fn ($t) => $t->id . '|' . $t->due_at->toDateString(), fn ($due) => new RadarNoteMail($due->count() > 1 ? "{$due->count()} tâches à terminer" : 'Une tâche à terminer',
                    $due->map(fn ($t) => [$t->title, 'Pour le ' . $t->due_at->format('d/m/Y') . ' : ' . Str::limit($t->tender->title, 120)])->all(), 'Voir les candidatures', route('admin.veille.bids')), [$tasks[0]->owner->email]);
            }
        });
        // Pièces et inscriptions qui expirent
        $assets = RadarAsset::whereNotNull('expires_at')->whereDate('expires_at', '<=', today()->addDays(30))->whereDate('expires_at', '>=', today())->orderBy('expires_at')->get();
        Notifier::send('asset', $assets, fn ($a) => $a->id . '|' . $a->expires_at->toDateString() . '|' . ($a->daysLeft() <= 7 ? 7 : 30), fn ($due) => new RadarNoteMail($due->count() > 1 ? "{$due->count()} pièces expirent bientôt" : 'Une pièce expire bientôt',
            $due->map(fn ($a) => [$a->confidential ? RadarAsset::CATEGORIES[$a->category] . ' (confidentiel)' : $a->title, 'Expire le ' . $a->expires_at->format('d/m/Y')])->all(), 'Ouvrir le référentiel', route('admin.veille.assets.index')));
        // Source stratégique muette
        $down = TenderSource::where('is_active', true)->where('priority', 1)->where('fails', '>=', 3)->get();
        Notifier::send('source', $down, fn ($s) => $s->id . '|' . ($s->last_ok_at?->toDateString() ?? 'jamais'), fn ($due) => new RadarNoteMail($due->count() > 1 ? "{$due->count()} sources stratégiques en panne" : 'Une source stratégique est en panne',
            $due->map(fn ($s) => [$s->name, $s->last_message . ' Dernière lecture réussie : ' . ($s->last_ok_at?->format('d/m/Y à H:i') ?? 'aucune') . '.'])->all(), 'Voir les sources', route('admin.veille.sources.index')));
    }

    /** Avis pertinents, ouverts et jamais envoyés ; avec $all, ceux déjà envoyés aussi. */
    public static function fresh(bool $all = false): Collection
    {
        return Tender::open()->notices()->targeted()->where('eligibility', '!=', 'no')->with('source')->when(!$all, fn ($q) => $q->whereNull('emailed_at'))->where('status', '!=', 'dismissed')->where('score', '>=', Config::minScore())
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
                Mail::to($address)->send(new TenderDigestMail($tenders, TenderSource::where('is_active', true)->whereIn('last_status', ['error', 'restricted'])->pluck('name')->all(), $all));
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
        if (Config::get('rhythm') === 'day') {
            $slot = $now->copy()->setTime((int) Config::get('hour'), 0);
            return $slot->gt($now) ? $slot->subDay() : $slot;
        }
        $slot = $now->copy()->startOfWeek(Carbon::MONDAY)->addDays((int) Config::get('day') - 1)->setTime((int) Config::get('hour'), 0);
        return $slot->gt($now) ? $slot->subWeek() : $slot;
    }

    public static function next(): Carbon
    {
        return Config::get('rhythm') === 'day' ? self::slot()->copy()->addDay() : self::slot()->copy()->addWeek();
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

    /** Le radar aurait dû tourner et ne l'a pas fait : planificateur arrêté, ou passage bloqué. */
    public static function stalled(): bool
    {
        $every = (int) Config::get('every') ?: 168;
        $last = TenderRun::whereNotNull('finished_at')->max('finished_at');
        return Config::enabled() && $last !== null && Carbon::parse($last)->lt(now()->subHours(max(3, $every * 3)));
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
        return Tender::open()->notices()->targeted()->where('status', 'new')->where('score', '>=', Config::minScore())->when($date, fn ($q) => $q->where('created_at', '>', $date))->count();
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

    /** Appel du planificateur de l'hébergeur : quatre minutes de recherche au plus, puis la suite au prochain appel. */
    public static function work(int $seconds = 240): void
    {
        $lock = Cache::lock('veille.work', $seconds + 170);
        if (!$lock->get()) {
            return;                                             // un appel précédent travaille encore
        }
        try {
            ignore_user_abort(true);
            $run = self::automatic();
            for ($stop = microtime(true) + $seconds; $run && !$run->finished_at && microtime(true) < $stop; $run->refresh()) {
                if (self::step($run) === null) {
                    sleep(3);                                   // une visite du site fait avancer une étape
                }
            }
        } finally {
            $lock->release();
        }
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
