<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sector;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SectorController extends Controller
{
    public function index()
    {
        return view('admin.sectors.index', ['sectors' => Sector::withCount(['clients' => fn ($q) => $q->where('is_active', true)])->orderBy('position')->get()]);
    }

    public function create()
    {
        return view('admin.sectors.form', ['sector' => new Sector(['position' => Sector::max('position') + 1])]);
    }

    public function store(Request $request)
    {
        Sector::create($this->validated($request, new Sector()));
        return redirect()->route('admin.secteurs.index')->with('status', 'Secteur créé.');
    }

    public function edit(Sector $sector)
    {
        return view('admin.sectors.form', compact('sector'));
    }

    public function update(Request $request, Sector $sector)
    {
        $sector->update($this->validated($request, $sector));
        return redirect()->route('admin.secteurs.index')->with('status', 'Secteur enregistré.');
    }

    public function destroy(Sector $sector)
    {
        $sector->delete();
        return back()->with('status', 'Secteur supprimé.');
    }

    private function validated(Request $request, Sector $s): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'slug' => ['nullable', 'regex:/^[a-z0-9-]+$/', 'max:80', Rule::unique('sectors', 'slug')->ignore($s->id)],
            'position' => 'nullable|integer|min:0',
            'displayed_count' => 'nullable|integer|min:0|max:9999',
        ], [], ['name' => 'nom', 'displayed_count' => 'nombre affiché']);
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']);
        $data['position'] = $data['position'] ?? 0;
        $data['displayed_count'] = $data['displayed_count'] ?? null;
        return $data;
    }
}
