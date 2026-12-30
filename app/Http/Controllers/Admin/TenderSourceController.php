<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TenderSource;
use App\Support\Veille\Collector;
use App\Support\Veille\Countries;
use App\Support\Veille\Fetcher;
use App\Support\Veille\Scorer;
use App\Support\Veille\SourceException;
use Illuminate\Http\Request;

/** Sites officiels suivis par la veille. */
class TenderSourceController extends Controller
{
    public function index()
    {
        return view('admin.veille.sources', ['sources' => TenderSource::where('type', '!=', 'internal')->withCount('tenders')->with(['checks' => fn ($q) => $q->latest('id')->limit(8)])->orderBy('position')->orderBy('id')->get()]);
    }

    public function create()
    {
        return $this->form(new TenderSource(['type' => 'page', 'is_active' => true]));
    }

    public function edit(TenderSource $source)
    {
        return $this->form($source);
    }

    private function form(TenderSource $source)
    {
        return view('admin.veille.source-form', ['source' => $source, 'countries' => [Countries::REGION => 'Organisme régional (pays lu dans l\'intitulé)'] + collect(Countries::ALL)->map(fn ($c) => $c[0])->sortBy(fn ($n) => Countries::plain($n))->all()]);
    }

    public function store(Request $request)
    {
        TenderSource::create($this->validated($request) + ['position' => TenderSource::max('position') + 1]);
        return redirect()->route('admin.veille.sources.index')->with('status', 'Source ajoutée. Elle sera lue au prochain passage.');
    }

    public function update(Request $request, TenderSource $source)
    {
        $data = $this->validated($request);
        // Adresse ou lecture changée : repartir de zéro
        $source->update($data + ($data['url'] !== $source->url || $data['type'] !== $source->type ? ['found_url' => null, 'fails' => 0, 'last_status' => null, 'last_message' => null] : []));
        return redirect()->route('admin.veille.sources.index')->with('status', 'Source enregistrée.');
    }

    public function toggle(TenderSource $source)
    {
        abort_if($source->type === 'internal', 404);
        $source->update(['is_active' => !$source->is_active]);
        return back()->with('status', $source->name . ($source->is_active ? ' : suivie.' : ' : mise en pause.'));
    }

    public function destroy(TenderSource $source)
    {
        abort_if($source->type === 'internal', 404);
        $source->delete();
        return redirect()->route('admin.veille.sources.index')->with('status', 'Source supprimée, avec ses avis.');
    }

    /** Essai avant enregistrement : premiers avis reconnus. */
    public function test(Request $request)
    {
        $source = new TenderSource($this->validated($request));
        if ($source->type === 'manual') {
            return response()->json(['message' => 'Cette source se consulte à la main : rien à essayer.', 'items' => []]);
        }
        @set_time_limit(120);
        try {
            $items = array_values(Collector::collect($source));
        } catch (SourceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Erreur pendant la lecture de cette page.'], 422);
        }
        $scorer = new Scorer();
        return response()->json([
            'message' => $items ? count($items) . ' avis ouvert(s) reconnu(s). Vérifiez que les intitulés et les dates sont justes.' . ($source->found_url ? ' Page trouvée sur ce site : ' . $source->found_url : '') : "Aucun avis ouvert reconnu. Vérifiez que l'adresse mène bien à la liste des avis, ou précisez la partie d'adresse commune.",
            'items' => array_map(fn ($i) => ['title' => $i['title'], 'country' => Countries::name($i['country']), 'published' => $i['published_at'] ? date('d/m/Y', strtotime($i['published_at'])) : null, 'deadline' => $i['deadline_at'] ? date('d/m/Y', strtotime($i['deadline_at'])) : null, 'url' => $i['url'],
                'score' => $scorer->rate($i['title'], trim($i['summary'] . ' ' . $i['category']))['score']], array_slice($items, 0, 8)),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'type' => 'required|in:' . implode(',', array_keys(TenderSource::TYPES)),
            'url' => ['required', 'url:http,https', 'max:500', function ($attr, $value, $fail) {
                try {
                    Fetcher::guard($value);
                } catch (SourceException $e) {
                    $fail($e->getMessage());
                }
            }],
            'kind' => 'sometimes|in:' . implode(',', array_keys(TenderSource::KINDS)),
            'country' => 'nullable|in:' . Countries::REGION . ',' . implode(',', array_keys(Countries::ALL)), 'family' => 'nullable|in:' . implode(',', array_keys(TenderSource::FAMILIES)), 'language' => 'nullable|string|max:40', 'priority' => 'sometimes|required|integer|in:1,2,3', 'terms' => 'nullable|string|max:255', 'link_pattern' => 'nullable|string|max:190', 'note' => 'nullable|string|max:255',
        ], [], ['name' => 'nom', 'url' => 'adresse', 'country' => 'pays']);
        return $data + ['is_active' => $request->boolean('is_active', true)];
    }
}
