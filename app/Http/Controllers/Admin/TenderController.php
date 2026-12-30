<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tender;
use App\Models\TenderBuyer;
use App\Models\TenderRun;
use App\Models\TenderSource;
use App\Support\Veille\Config;
use App\Support\Veille\Countries;
use App\Support\Veille\Directory;
use App\Support\Veille\Issuer;
use App\Support\Veille\Runner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Veille des appels d'offres : liste, lancement, envoi et réglages. */
class TenderController extends Controller
{
    public const VIEWS = ['toutes' => 'Tous les marchés', 'pertinentes' => 'Pour BOMOKO', 'actualites' => 'Actualités', 'retenues' => 'Retenues', 'ecartees' => 'Écartées'];
    public const SORTS = ['publication' => 'Plus récentes', 'limite' => 'Par date limite', 'pertinence' => 'Par pertinence', 'recent' => 'Dernières trouvées'];
    public const ISSUERS = Issuer::KINDS;

    public function index(Request $request)
    {
        $view = array_key_exists($request->query('vue', ''), self::VIEWS) ? $request->query('vue') : 'toutes';
        $tenders = $this->query($request, $view)->with('source')->paginate(30)->withQueryString();
        $relevant = fn () => Tender::open()->notices()->where('score', '>=', Config::minScore());
        return view('admin.veille.index', [
            'since' => Runner::visit($request->user()->id), 'running' => (bool) Runner::current(),
            'tenders' => $tenders, 'view' => $view, 'sort' => $this->sort($request, $view),
            'counts' => ['pertinentes' => $relevant()->where('status', '!=', 'dismissed')->count(), 'retenues' => Tender::where('status', 'kept')->count(), 'toutes' => Tender::open()->notices()->where('status', '!=', 'dismissed')->count(), 'actualites' => Tender::where('kind', 'news')->where('status', '!=', 'dismissed')->count(), 'ecartees' => Tender::where('status', 'dismissed')->count()],
            'kpis' => ['week' => $relevant()->where('status', '!=', 'dismissed')->where('created_at', '>=', now()->subDays(7))->count(),
                'soon' => $relevant()->where('status', '!=', 'dismissed')->whereBetween('deadline_at', [today()->toDateString(), today()->addDays(7)->toDateString()])->count(), 'fresh' => Runner::fresh()->count()],
            'sources' => TenderSource::where('type', '!=', 'manual')->orderBy('position')->get(['id', 'name', 'is_active', 'last_status']),
            'manual' => TenderSource::where('type', 'manual')->where('is_active', true)->orderBy('position')->get(),
            'countries' => Tender::open()->whereNotNull('country')->distinct()->pluck('country')->mapWithKeys(fn ($c) => [$c => Countries::name($c)])->sort(),
            'last' => TenderRun::whereNotNull('finished_at')->latest('id')->first(), 'runs' => TenderRun::whereNotNull('finished_at')->latest('id')->take(8)->get(),
        ]);
    }

    private function query(Request $request, string $view): Builder
    {
        $q = Tender::query()
            ->when($view === 'pertinentes', fn ($q) => $q->open()->notices()->where('score', '>=', Config::minScore())->where('status', '!=', 'dismissed'))
            ->when($view === 'retenues', fn ($q) => $q->where('status', 'kept'))
            ->when($view === 'toutes', fn ($q) => $q->open()->notices()->where('status', '!=', 'dismissed'))
            ->when($view === 'actualites', fn ($q) => $q->where('kind', 'news')->where('status', '!=', 'dismissed'))
            ->when(is_string($request->query('acheteur')) ? $request->query('acheteur') : null, fn ($q, $b) => $q->where('buyer', $b))
            ->when($request->query('emetteur'), fn ($q, $e) => $this->issuer($q, $e))
            ->when($view === 'ecartees', fn ($q) => $q->where('status', 'dismissed'))
            ->when($request->query('pays'), fn ($q, $c) => $q->where('country', $c))
            ->when($request->query('source'), fn ($q, $s) => $q->where('tender_source_id', $s))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('buyer', 'like', "%$s%")->orWhere('reference', 'like', "%$s%")));
        return match ($this->sort($request, $view)) {
            'limite' => $q->orderByRaw('deadline_at is null')->orderBy('deadline_at')->orderByDesc('score'),
            'recent' => $q->latest('id'),
            'publication' => $q->orderByRaw('coalesce(published_at, created_at) desc')->orderByDesc('score')->orderByDesc('id'),
            default => $q->orderByDesc('score')->orderByRaw('deadline_at is null')->orderBy('deadline_at'),
        };
    }

    private function sort(Request $request, string $view): string
    {
        $tri = $request->query('tri');
        return is_string($tri) && isset(self::SORTS[$tri]) ? $tri : ($view === 'pertinentes' ? 'pertinence' : 'publication');
    }

    /** Nature de l'émetteur, d'après le nom de l'acheteur et la source. */
    private function issuer(Builder $q, mixed $issuer): Builder
    {
        $like = fn ($w, $key) => collect(Issuer::WORDS[$key])->each(fn ($x) => $w->orWhere('buyer', 'like', "%{$x}%"));
        $national = fn ($s) => $s->whereNotNull('country')->where('country', '!=', Countries::REGION);
        return match ($issuer) {
            'ministeres' => $q->where(fn ($w) => $like($w, 'ministeres')),
            'collectivites' => $q->where(fn ($w) => $like($w, 'collectivites')),
            'organisations' => $q->whereHas('source', fn ($s) => $s->where(fn ($w) => $w->whereNull('country')->orWhere('country', Countries::REGION))),
            'agences' => $q->whereHas('source', $national)->where(fn ($n) => $n->whereNull('buyer')->orWhereNot(fn ($w) => $like($w, 'ministeres') && $like($w, 'collectivites'))),
            default => $q,
        };
    }

    /** Annuaire des ministères, collectivités et organismes qui publient. */
    public function buyers(Request $request)
    {
        $q = $this->buyerQuery($request);
        return view('admin.veille.buyers', ['buyers' => $q->paginate(50)->withQueryString(), 'counts' => TenderBuyer::selectRaw('kind, count(*) as n')->groupBy('kind')->pluck('n', 'kind'),
            'countries' => TenderBuyer::whereNotNull('country')->distinct()->pluck('country')->mapWithKeys(fn ($c) => [$c => Countries::name($c)])->sort()]);
    }

    public function buyersExport(Request $request)
    {
        $rows = $this->buyerQuery($request)->limit(10000)->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Émetteur', 'Nature', 'Pays', 'Avis repérés', 'Dernier avis'], ';');
            foreach ($rows as $b) {
                fputcsv($out, csv_safe([$b->name, Issuer::KINDS[$b->kind] ?? '', $b->countryName(), $b->notices, $b->last_notice_at?->format('d/m/Y')]), ';');
            }
            fclose($out);
        }, 'emetteurs-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function buyerQuery(Request $request): Builder
    {
        return TenderBuyer::query()->when($request->query('nature'), fn ($q, $k) => $q->where('kind', $k))->when($request->query('pays'), fn ($q, $c) => $q->where('country', $c))
            ->when($request->query('q'), fn ($q, $s) => $q->where('name', 'like', "%$s%"))->orderByDesc('last_notice_at')->orderByDesc('notices')->orderBy('name');
    }

    /** Couverture : portails, organisations et avis de chaque pays. */
    public function countries()
    {
        $sources = TenderSource::where('is_active', true)->orderBy('position')->get();
        $count = fn ($q) => $q->whereNotNull('country')->selectRaw('country, count(*) as n')->groupBy('country')->pluck('n', 'country');
        return view('admin.veille.countries', [
            'countries' => collect(Countries::ALL)->map(fn ($c) => $c[0])->sortBy(fn ($n) => Countries::plain($n)),
            'byCountry' => $sources->whereNotNull('country')->where('country', '!=', Countries::REGION)->groupBy('country'),
            'shared' => $sources->filter(fn ($s) => !$s->country || $s->country === Countries::REGION),
            'open' => $count(Tender::open()->notices()), 'news' => $count(Tender::where('kind', 'news')->where('status', '!=', 'dismissed')), 'followed' => Config::countries(), 'gaps' => Directory::GAPS,
        ]);
    }

    /** Annuaire complet des sources, au format CSV. */
    public function directory()
    {
        $rows = TenderSource::orderBy('position')->get()->sortBy(fn ($s) => Countries::plain(Countries::name($s->country)), SORT_REGULAR);
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Pays', 'Site', 'Contenu', 'Lecture', 'État', 'Avis ouverts', 'Dernière lecture', 'Adresse', 'Note'], ';');
            foreach ($rows as $s) {
                fputcsv($out, csv_safe([$s->country ? Countries::name($s->country) : 'Plusieurs pays', $s->name, TenderSource::KINDS[$s->kind] ?? '', TenderSource::TYPES[$s->type] ?? $s->type, $s->state()[0], $s->last_count, $s->last_run_at?->format('d/m/Y H:i'), $s->site(), $s->last_message ?: $s->note]), ';');
            }
            foreach (Directory::GAPS as $code => $note) {
                fputcsv($out, csv_safe([Countries::name($code), 'Portail national', 'Avis de marchés', '', 'Non suivi', '', '', '', $note]), ';');
            }
            fclose($out);
        }, 'portails-marches-publics-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function update(Request $request, Tender $tender)
    {
        $tender->update($request->validate(['status' => 'required|in:' . implode(',', array_keys(Tender::STATUSES))]));
        return $request->expectsJson() ? response()->json(['status' => $tender->status, 'label' => Tender::STATUSES[$tender->status]]) : back()->with('status', 'Offre mise à jour : ' . mb_strtolower(Tender::STATUSES[$tender->status]) . '.');
    }

    /** Une étape du passage : le tableau de bord rappelle cette adresse jusqu'à la fin. Avec « auto », rien ne part avant l'heure. */
    public function step(Request $request)
    {
        $run = $request->boolean('auto') ? Runner::automatic() : (Runner::current() ?? Runner::start('manual'));
        if (!$run) {
            return response()->json(['idle' => true]);
        }
        $busy = Runner::step($run) === null;                    // une étape avance déjà ailleurs
        $run->refresh();
        $done = $run->total - count($run->pending);
        return response()->json(['done' => $done, 'total' => $run->total, 'finished' => (bool) $run->finished_at, 'busy' => $busy, 'fresh' => $run->finished_at ? Runner::since($run->created_at->copy()->subSecond()) : 0, 'next' => $run->pending ? TenderSource::find($run->pending[0])?->name : null,
            'message' => "{$run->found} avis ouverts lus, {$run->created} nouveaux" . ($run->failed ? ", {$run->failed} source(s) en erreur" : '') . '.']);
    }

    /** Envoie les nouvelles offres ; avec « toutes », aussi celles déjà envoyées. */
    public function send(Request $request)
    {
        [$ok, $message] = Runner::mail(all: $request->boolean('toutes'));
        return back()->with($ok ? 'status' : 'problem', $message);
    }

    public function export(Request $request)
    {
        $view = array_key_exists($request->query('vue', ''), self::VIEWS) ? $request->query('vue') : 'toutes';
        $rows = $this->query($request, $view)->with('source')->limit(3000)->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Note', 'Pays', 'Intitulé', 'Acheteur', 'Référence', 'Publication', 'Date limite', 'Source', 'Statut', 'Adresse'], ';');
            foreach ($rows as $t) {
                fputcsv($out, csv_safe([$t->score, $t->countryName(), $t->title, $t->buyer, $t->reference, $t->published_at?->format('d/m/Y'), $t->deadline_at?->format('d/m/Y'), $t->source->name, Tender::STATUSES[$t->status], $t->url]), ';');
            }
            fclose($out);
        }, 'appels-d-offres-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function settings()
    {
        return view('admin.veille.settings', ['countries' => collect(Countries::ALL)->map(fn ($c) => $c[0])->sortBy(fn ($n) => Countries::plain($n)), 'followed' => Config::countries()]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'emails' => 'nullable|string|max:1000', 'day' => 'required|integer|between:1,7', 'hour' => 'required|integer|between:0,23', 'every' => 'required|integer|in:' . implode(',', array_keys(Config::EVERY)), 'min_score' => 'required|integer|between:1,100', 'alert_score' => 'sometimes|required|integer|between:1,100',
            'countries' => 'required|array|min:1', 'countries.*' => 'in:' . implode(',', array_keys(Countries::ALL)),
            'keywords' => 'required|string|max:8000', 'excluded' => 'nullable|string|max:4000', 'ignored' => 'nullable|string|max:4000',
        ], ['countries.required' => 'Choisissez au moins un pays.'], ['emails' => 'destinataires', 'keywords' => 'mots recherchés']);
        $emails = array_filter(preg_split('/[\s,;]+/', (string) $data['emails']));
        if ($bad = array_filter($emails, fn ($e) => !filter_var($e, FILTER_VALIDATE_EMAIL))) {
            throw ValidationException::withMessages(['emails' => 'Adresse non valide : ' . implode(', ', $bad)]);
        }
        if (count($emails) > 15) {
            throw ValidationException::withMessages(['emails' => '15 destinataires au maximum.']);
        }
        Config::put(['emails' => implode("\n", $emails), 'countries' => count($data['countries']) === count(Countries::ALL) ? '' : implode(',', $data['countries']),
            'excluded' => $data['excluded'] ?? ' ', 'ignored' => $data['ignored'] ?? ' ', 'enabled' => $request->boolean('enabled') ? 1 : 0, 'empty_mail' => $request->boolean('empty_mail') ? 1 : 0, 'blink' => $request->boolean('blink') ? 1 : 0, 'alert' => $request->boolean('alert') ? 1 : 0, 'remind' => $request->boolean('remind') ? 1 : 0]
            + collect($data)->only(['day', 'hour', 'every', 'min_score', 'alert_score', 'keywords'])->all());
        Runner::rescore();
        return back()->with('status', 'Réglages enregistrés, notes recalculées.');
    }
}
