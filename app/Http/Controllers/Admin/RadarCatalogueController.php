<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RadarService;
use App\Support\Veille\Catalogue;
use App\Support\Veille\Runner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Catalogue des expertises de BOMOKO : seule référence d'entrée dans le radar commercial. */
class RadarCatalogueController extends Controller
{
    public function index()
    {
        return view('admin.veille.catalogue', ['families' => RadarService::orderBy('position')->orderBy('id')->get()->groupBy('family')]);
    }

    /** Statuts et priorités de toute la liste. */
    public function update(Request $request)
    {
        $data = $request->validate(['services' => 'required|array', 'services.*.status' => 'required|in:' . implode(',', array_keys(Catalogue::STATUSES)), 'services.*.priority' => 'required|integer|between:0,10']);
        DB::transaction(function () use ($data) {
            foreach (RadarService::whereIn('id', array_keys($data['services']))->get() as $s) {
                $s->update($data['services'][$s->id]);
            }
        });
        Runner::rescore();
        return back()->with('status', 'Catalogue enregistré, marchés reclassés.');
    }

    public function edit(RadarService $service)
    {
        return view('admin.veille.service', compact('service'));
    }

    public function create()
    {
        return view('admin.veille.service', ['service' => new RadarService(['status' => 'pending', 'priority' => 5])]);
    }

    public function save(Request $request, ?RadarService $service = null)
    {
        $service ??= new RadarService(['position' => RadarService::max('position') + 1]);
        $service->fill($request->validate([
            'family' => 'required|string|max:80', 'name' => 'required|string|max:160', 'status' => 'required|in:' . implode(',', array_keys(Catalogue::STATUSES)), 'priority' => 'required|integer|between:0,10',
            'terms' => 'required|string|max:6000', 'codes' => 'nullable|string|max:190', 'references' => 'nullable|string|max:5000',
        ], [], ['family' => 'famille', 'name' => 'prestation', 'terms' => 'termes']))->save();
        Runner::rescore();
        return redirect()->route('admin.veille.catalogue')->with('status', 'Prestation enregistrée, marchés reclassés.');
    }

    public function destroy(RadarService $service)
    {
        $service->delete();
        Runner::rescore();
        return redirect()->route('admin.veille.catalogue')->with('status', 'Prestation supprimée.');
    }
}
