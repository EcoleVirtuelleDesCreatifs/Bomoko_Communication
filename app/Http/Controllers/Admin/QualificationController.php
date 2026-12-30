<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RadarAsset;
use App\Models\RadarService;
use App\Models\Tender;
use App\Models\TenderBid;
use App\Models\TenderCheck;
use App\Models\TenderSource;
use App\Models\TenderTask;
use App\Models\User;
use App\Support\Veille\Collector;
use App\Support\Veille\Countries;
use App\Support\Veille\Fetcher;
use App\Support\Veille\Matcher;
use App\Support\Veille\Notice;
use App\Support\Veille\Priority;
use App\Support\Veille\Runner;
use App\Support\Veille\Scorer;
use App\Support\Veille\SourceException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Fiche d'un marché : preuves, éligibilité, décision GO / NO GO et suivi de la candidature. */
class QualificationController extends Controller
{
    public function show(Request $request, Tender $tender)
    {
        if ($tender->merged_into && ($main = Tender::find($tender->merged_into))) {
            return redirect()->route('admin.veille.show', $main)->with('status', 'Cette publication est réunie avec la fiche ci-dessous.');
        }
        $tender->load(['source', 'publications.source', 'events.user', 'checks', 'tasks.owner', 'bid.owner', 'bid.decider']);
        return view('admin.veille.show', [
            't' => $tender, 'bid' => $tender->bid, 'priority' => Priority::of($tender, $tender->bid), 'services' => RadarService::whereIn('id', $tender->services ?? [])->get(),
            'similar' => $request->user()->radar('sort') ? Matcher::suggestions($tender) : collect(), 'merged' => Tender::where('merged_into', $tender->id)->get(['id', 'title']),
            'users' => $this->team(), 'assets' => $tender->assets()->visibleTo($request->user())->get(), 'library' => RadarAsset::visibleTo($request->user())->orderBy('title')->get(['id', 'title', 'category']),
        ]);
    }

    /** Personnes qui ont accès au radar. */
    private function team()
    {
        return User::where('is_active', true)->where(fn ($q) => $q->where('role', 'admin')->orWhereNotNull('radar_role'))->orderBy('name')->pluck('name', 'id');
    }

    /** Correction du classement automatique. */
    public function classify(Request $request, Tender $tender)
    {
        $data = $request->validate(['relevance' => 'required|in:auto,' . implode(',', array_keys(Scorer::CLASSES)), 'body' => 'nullable|string|max:500']);
        $auto = $data['relevance'] === 'auto';
        $old = $tender->relevance;
        $rate = (new Scorer())->rate($tender->title, trim($tender->summary . '. ' . $tender->category . '. ' . implode('. ', array_column($tender->lots ?? [], 'title')), '. '), null, $auto ? null : $data['relevance']);
        $tender->update($rate + ['locked' => !$auto]);
        $tender->log('class', trim(($auto ? 'Classement automatique rétabli : ' : 'Classement corrigé : ' . Scorer::CLASSES[$old] . ' → ') . Scorer::CLASSES[$tender->relevance] . '. ' . ($data['body'] ?? '')), ['old' => $old, 'new' => $tender->relevance], $request->user()->id);
        return back()->with('status', 'Classement enregistré.');
    }

    /** Statut officiel constaté par une personne, quand le site ne le dit pas de façon lisible. */
    public function official(Request $request, Tender $tender)
    {
        $data = $request->validate(['official' => 'required|in:auto,suspended,cancelled,awarded,relaunched', 'deadline_at' => 'nullable|date', 'deadline_time' => 'nullable|date_format:H:i', 'body' => 'required|string|max:500'], [], ['body' => 'preuve ou source']);
        $new = $data['official'] === 'auto' ? null : $data['official'];
        $old = $tender->deadline_at?->toDateString();
        $set = ['official' => $new, 'deadline_time' => $data['deadline_time'] ?? $tender->deadline_time];
        if (!empty($data['deadline_at']) && $data['deadline_at'] !== $old) {
            $set['deadline_at'] = $data['deadline_at'];
            $tender->log('version', 'Date limite corrigée à la main : ' . ($old ? date('d/m/Y', strtotime($old)) . ' → ' : '') . date('d/m/Y', strtotime($data['deadline_at'])) . '. ' . $data['body'], ['field' => 'deadline_at', 'old' => $old, 'new' => $data['deadline_at']], $request->user()->id);
        }
        if ($new !== $tender->official) {
            $tender->log('official', ($new ? Notice::OFFICIAL[$new][0] : 'Statut déduit des dates') . '. ' . $data['body'], ['new' => $new], $request->user()->id);
        }
        $tender->update($set);
        return back()->with('status', 'Statut officiel enregistré.');
    }

    /** Contrôles d'éligibilité : première préparation, ajout ou mise à jour. */
    public function checks(Request $request, Tender $tender)
    {
        $data = $request->validate([
            'checks' => 'nullable|array|max:60', 'checks.*.state' => 'required|in:' . implode(',', array_keys(TenderCheck::STATES)), 'checks.*.evidence' => 'nullable|string|max:1000', 'checks.*.due_at' => 'nullable|date',
            'checks.*.partner_ok' => 'nullable|boolean', 'new' => 'nullable|string|max:190', 'prepare' => 'nullable|boolean',
        ]);
        DB::transaction(function () use ($data, $tender, $request) {
            if (!empty($data['prepare'])) {
                self::prepare($tender);
            }
            foreach ($data['checks'] ?? [] as $id => $c) {
                $tender->checks()->whereKey($id)->first()?->update(['state' => $c['state'], 'evidence' => $c['evidence'] ?? null, 'due_at' => $c['due_at'] ?? null, 'partner_ok' => !empty($c['partner_ok']), 'user_id' => $request->user()->id]);
            }
            if (filled($data['new'] ?? null)) {
                $tender->checks()->create(['label' => $data['new']]);
            }
            $tender->recheck();
        });
        return redirect()->to(route('admin.veille.show', $tender) . '#eligibilite')->with('status', 'Éligibilité : ' . mb_strtolower(Tender::ELIGIBILITY[$tender->eligibility][0]) . '.');
    }

    /** Conditions courantes, toutes « inconnues » ; seul l'appel réservé aux individus est déjà rempli, avec sa preuve. */
    public static function prepare(Tender $tender): void
    {
        if ($tender->checks()->exists()) {
            return;
        }
        foreach (TenderCheck::DEFAULTS as $i => $label) {
            $only = $i === 0 && $tender->candidate === 'individual';
            $tender->checks()->create(['label' => $label, 'state' => $only ? 'no' : 'unknown', 'evidence' => $only ? 'Avis destiné à un consultant individuel, d\'après son intitulé ou son descriptif.' : null]);
        }
    }

    /** Évaluation interne et responsable. */
    public function bid(Request $request, Tender $tender)
    {
        $money = $request->user()->radar('money');
        $data = $request->validate([
            'owner_id' => ['nullable', Rule::in($this->team()->keys())], 'feasibility' => 'nullable|integer|between:0,4', 'potential' => 'nullable|integer|between:0,4', 'partners' => 'nullable|integer|between:0,4',
        ] + ($money ? ['cost' => 'nullable|numeric|min:0|max:999999999999', 'revenue' => 'nullable|numeric|min:0|max:999999999999', 'margin' => 'nullable|numeric|between:-100,100'] : []), [], ['cost' => 'coût', 'revenue' => 'chiffre d\'affaires', 'margin' => 'marge']);
        $this->open($tender)->update($data);
        return back()->with('status', 'Évaluation enregistrée.');
    }

    /** Candidature de ce marché, créée au besoin ; l'offre passe dans les retenues. */
    private function open(Tender $tender): TenderBid
    {
        if ($tender->status !== 'kept') {
            $tender->update(['status' => 'kept']);
        }
        self::prepare($tender);
        return TenderBid::firstOrCreate(['tender_id' => $tender->id]);
    }

    /** Décision commerciale : réservée à la direction, motivée et journalisée. */
    public function decide(Request $request, Tender $tender)
    {
        $data = $request->validate(['decision' => 'required|in:' . implode(',', array_keys(TenderBid::DECISIONS)), 'body' => 'required|string|max:500'], [], ['body' => 'motif']);
        if ($data['decision'] === 'go' && $tender->eligibility === 'no') {
            throw ValidationException::withMessages(['decision' => 'Une condition éliminatoire est confirmée : un GO direct n\'est pas possible. Corrigez le contrôle d\'éligibilité s\'il est faux.']);
        }
        DB::transaction(function () use ($data, $tender, $request) {
            $bid = $this->open($tender);
            $stage = ['go' => 'preparation', 'conditional' => 'preparation', 'follow' => 'analyse', 'nogo' => 'dropped'][$data['decision']];
            $bid->update(['decision' => $data['decision'], 'decided_by' => $request->user()->id, 'decided_at' => now(), 'stage' => in_array($bid->stage, ['validation', 'submitted', 'won', 'lost'], true) && $stage === 'preparation' ? $bid->stage : $stage, 'reason' => $data['decision'] === 'nogo' ? $data['body'] : $bid->reason]);
            $tender->log('decision', TenderBid::DECISIONS[$data['decision']][0] . '. ' . $data['body'], ['decision' => $data['decision'], 'score' => $tender->score, 'eligibility' => $tender->eligibility], $request->user()->id);
        });
        return back()->with('status', 'Décision enregistrée : ' . TenderBid::DECISIONS[$data['decision']][0] . '.');
    }

    public function stage(Request $request, Tender $tender)
    {
        $sent = in_array($request->input('stage'), ['submitted', 'won', 'lost'], true);
        $data = $request->validate([
            'stage' => 'required|in:' . implode(',', array_keys(TenderBid::STAGES)), 'submitted_at' => [$sent ? 'required' : 'nullable', 'date'], 'submitted_amount' => 'nullable|numeric|min:0', 'proof' => [$sent ? 'required' : 'nullable', 'string', 'max:500'],
            'result_at' => 'nullable|date', 'awarded_amount' => 'nullable|numeric|min:0', 'reason' => [in_array($request->input('stage'), ['lost', 'dropped'], true) ? 'required' : 'nullable', 'string', 'max:500'],
        ], [], ['submitted_at' => 'date de dépôt', 'proof' => 'preuve de dépôt', 'reason' => 'motif', 'stage' => 'étape']);
        $bid = $this->open($tender);
        if (in_array($data['stage'], TenderBid::AFTER_GO, true) && !in_array($bid->decision, ['go', 'conditional'], true)) {
            throw ValidationException::withMessages(['stage' => 'Cette étape demande d\'abord une décision GO.']);
        }
        if (!$request->user()->radar('money')) {
            unset($data['submitted_amount'], $data['awarded_amount']);
        }
        $old = $bid->stage;
        $bid->update(array_filter($data, fn ($v) => $v !== null));
        if ($old !== $bid->stage) {
            $tender->log('stage', TenderBid::STAGES[$old] . ' → ' . TenderBid::STAGES[$bid->stage] . '.' . (filled($data['reason'] ?? null) ? ' ' . $data['reason'] : ''), ['old' => $old, 'new' => $bid->stage], $request->user()->id);
        }
        return back()->with('status', 'Candidature : ' . mb_strtolower(TenderBid::STAGES[$bid->stage]) . '.');
    }

    public function comment(Request $request, Tender $tender)
    {
        $tender->log('comment', $request->validate(['body' => 'required|string|max:2000'], [], ['body' => 'commentaire'])['body'], [], $request->user()->id);
        return redirect()->to(route('admin.veille.show', $tender) . '#journal')->with('status', 'Commentaire ajouté.');
    }

    public function task(Request $request, Tender $tender)
    {
        $tender->tasks()->create($request->validate(['title' => 'required|string|max:190', 'due_at' => 'nullable|date', 'owner_id' => ['nullable', Rule::in($this->team()->keys())]], [], ['title' => 'tâche']));
        return redirect()->to(route('admin.veille.show', $tender) . '#taches')->with('status', 'Tâche ajoutée.');
    }

    public function toggleTask(TenderTask $task)
    {
        $task->update(['done_at' => $task->done_at ? null : now()]);
        return redirect()->to(route('admin.veille.show', $task->tender_id) . '#taches');
    }

    public function deleteTask(TenderTask $task)
    {
        $task->delete();
        return redirect()->to(route('admin.veille.show', $task->tender_id) . '#taches')->with('status', 'Tâche supprimée.');
    }

    /** Pièces du référentiel jointes à la candidature. */
    public function assets(Request $request, Tender $tender)
    {
        $mine = RadarAsset::visibleTo($request->user())->pluck('id');
        $data = $request->validate(['assets' => 'nullable|array', 'assets.*' => Rule::in($mine)]);
        // Les pièces confidentielles que cette personne ne voit pas restent attachées
        $tender->assets()->sync([...$tender->assets()->whereNotIn('radar_assets.id', $mine)->pluck('radar_assets.id'), ...($data['assets'] ?? [])]);
        return back()->with('status', 'Pièces de la candidature enregistrées.');
    }

    /** Réunit deux fiches d'une même procédure ; l'opération s'annule. */
    public function merge(Request $request, Tender $tender)
    {
        $other = Tender::whereNull('merged_into')->where('id', '!=', $tender->id)->findOrFail($request->validate(['other' => 'required|integer'])['other']);
        abort_if(TenderBid::where('tender_id', $other->id)->exists(), 422, 'L\'autre fiche a déjà une candidature : ouvrez-la, puis réunissez-y celle-ci.');
        DB::transaction(function () use ($tender, $other, $request) {
            Tender::where('merged_into', $other->id)->update(['merged_into' => $tender->id]);
            $other->update(['merged_into' => $tender->id]);
            $tender->log('merge', 'Réunie avec : ' . $other->title, ['other' => $other->id], $request->user()->id);
        });
        return back()->with('status', 'Fiches réunies.');
    }

    public function split(Request $request, Tender $tender)
    {
        $main = Tender::findOrFail($tender->merged_into);
        $tender->update(['merged_into' => null]);
        $main->log('merge', 'Séparée de : ' . $tender->title, ['other' => $tender->id], $request->user()->id);
        return redirect()->route('admin.veille.show', $main)->with('status', 'Fiches séparées.');
    }

    public function create()
    {
        return view('admin.veille.create', ['countries' => [Countries::REGION => 'Plusieurs pays'] + collect(Countries::ALL)->map(fn ($c) => $c[0])->sortBy(fn ($n) => Countries::plain($n))->all()]);
    }

    /** Avis officiel saisi à la main, pour les sites que le radar ne peut pas lire. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|min:8|max:900', 'country' => 'required|in:' . Countries::REGION . ',' . implode(',', array_keys(Countries::ALL)), 'type' => 'required|in:' . implode(',', array_keys(Notice::TYPES)),
            'url' => ['required', 'url:http,https', 'max:1000', function ($a, $v, $fail) {
                try {
                    Fetcher::guard($v);
                } catch (SourceException $e) {
                    $fail($e->getMessage());
                }
            }],
            'buyer' => 'nullable|string|max:250', 'reference' => 'nullable|string|max:120', 'published_at' => 'nullable|date|before_or_equal:today', 'deadline_at' => 'nullable|date', 'deadline_time' => 'nullable|date_format:H:i',
            'budget' => 'nullable|numeric|min:0', 'currency' => 'nullable|required_with:budget|string|size:3', 'summary' => 'nullable|string|max:5000',
        ], [], ['title' => 'intitulé', 'country' => 'pays', 'url' => 'adresse officielle', 'currency' => 'devise']);
        $data['kind'] = $data['type'] === 'plan' ? 'forecast' : 'notice';
        $data['currency'] = isset($data['currency']) ? strtoupper($data['currency']) : null;
        $data += ['reference' => null, 'summary' => null];
        $hash = Collector::hash($data);
        if ($old = Tender::firstWhere('hash', $hash)) {
            return redirect()->route('admin.veille.show', $old)->with('status', 'Ce marché est déjà dans le radar.');
        }
        $source = TenderSource::firstWhere('type', 'internal');
        $tender = Tender::create($data + (new Scorer())->rate($data['title'], $data['summary']) + ['hash' => $hash, 'tender_source_id' => $source->id, 'last_seen_at' => now(), 'candidate' => $c = Notice::candidate($data['title'], $data['summary']), 'eligibility' => $c ? 'no' : 'confirm']);
        $tender->publications()->create(['tender_source_id' => $source->id, 'hash' => $hash, 'url' => $data['url'], 'reference' => $data['reference'], 'deadline_at' => $data['deadline_at'] ?? null, 'last_seen_at' => now()]);
        $tender->log('comment', 'Avis ajouté à la main.', [], $request->user()->id);
        Runner::alert();
        return redirect()->route('admin.veille.show', $tender)->with('status', 'Marché ajouté : ' . mb_strtolower(Scorer::CLASSES[$tender->relevance]) . '.');
    }

    /** Suivi des candidatures par étape. */
    public function bids(Request $request)
    {
        $q = TenderBid::with(['owner', 'tender' => fn ($t) => $t->withCount(['tasks as tasks_left' => fn ($w) => $w->whereNull('done_at')])])->whereHas('tender')->when($request->query('responsable'), fn ($q, $u) => $q->where('owner_id', $u));
        $bids = $q->get()->sortBy(fn ($b) => $b->tender->deadline_at?->timestamp ?? PHP_INT_MAX)->groupBy('stage');
        return view('admin.veille.bids', ['bids' => $bids, 'users' => $this->team()]);
    }
}
