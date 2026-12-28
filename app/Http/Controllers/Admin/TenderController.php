<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tender;
use App\Models\TenderRun;
use App\Models\TenderSource;
use App\Support\Veille\Config;
use App\Support\Veille\Countries;
use App\Support\Veille\Runner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Veille des appels d'offres : liste, lancement, envoi et réglages. */
class TenderController extends Controller
{
    public const VIEWS = ['pertinentes' => 'Pertinentes', 'retenues' => 'Retenues', 'toutes' => 'Toutes', 'ecartees' => 'Écartées'];

    public function index(Request $request)
    {
        $view = array_key_exists($request->query('vue', ''), self::VIEWS) ? $request->query('vue') : 'pertinentes';
        $tenders = $this->query($request, $view)->with('source')->paginate(30)->withQueryString();
        $relevant = fn () => Tender::open()->where('score', '>=', Config::minScore());
        return view('admin.veille.index', [
            'since' => Runner::visit($request->user()->id), 'running' => (bool) Runner::current(),
            'tenders' => $tenders, 'view' => $view,
            'counts' => ['pertinentes' => $relevant()->where('status', '!=', 'dismissed')->count(), 'retenues' => Tender::where('status', 'kept')->count(), 'toutes' => Tender::open()->count(), 'ecartees' => Tender::where('status', 'dismissed')->count()],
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
            ->when($view === 'pertinentes', fn ($q) => $q->open()->where('score', '>=', Config::minScore())->where('status', '!=', 'dismissed'))
            ->when($view === 'retenues', fn ($q) => $q->where('status', 'kept'))
            ->when($view === 'toutes', fn ($q) => $q->open())
            ->when($view === 'ecartees', fn ($q) => $q->where('status', 'dismissed'))
            ->when($request->query('pays'), fn ($q, $c) => $q->where('country', $c))
            ->when($request->query('source'), fn ($q, $s) => $q->where('tender_source_id', $s))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('buyer', 'like', "%$s%")->orWhere('reference', 'like', "%$s%")));
        return match ($request->query('tri')) {
            'limite' => $q->orderByRaw('deadline_at is null')->orderBy('deadline_at')->orderByDesc('score'),
            'recent' => $q->latest('id'),
            'publication' => $q->orderByRaw('published_at is null')->orderByDesc('published_at')->orderByDesc('score'),
            default => $q->orderByDesc('score')->orderByRaw('deadline_at is null')->orderBy('deadline_at'),
        };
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
        $view = array_key_exists($request->query('vue', ''), self::VIEWS) ? $request->query('vue') : 'pertinentes';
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
            'emails' => 'nullable|string|max:1000', 'day' => 'required|integer|between:1,7', 'hour' => 'required|integer|between:0,23', 'every' => 'required|integer|in:' . implode(',', array_keys(Config::EVERY)), 'min_score' => 'required|integer|between:1,100',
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
            'excluded' => $data['excluded'] ?? ' ', 'ignored' => $data['ignored'] ?? ' ', 'enabled' => $request->boolean('enabled') ? 1 : 0, 'empty_mail' => $request->boolean('empty_mail') ? 1 : 0, 'blink' => $request->boolean('blink') ? 1 : 0]
            + collect($data)->only(['day', 'hour', 'every', 'min_score', 'keywords'])->all());
        Runner::rescore();
        return back()->with('status', 'Réglages enregistrés, notes recalculées.');
    }
}
