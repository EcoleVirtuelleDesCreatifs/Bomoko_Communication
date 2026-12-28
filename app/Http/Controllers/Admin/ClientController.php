<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Sector;
use App\Support\ImageUploader;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::with('sector')
            ->when($request->secteur, fn ($q, $s) => $q->where('sector_id', $s))
            ->orderBy('position')->orderBy('id')->get();
        $sectors = Sector::orderBy('position')->get();
        return view('admin.clients.index', compact('clients', 'sectors'));
    }

    public function create()
    {
        return view('admin.clients.form', ['client' => new Client(['is_active' => true, 'on_home' => true, 'position' => Client::max('position') + 1]), 'sectors' => Sector::orderBy('position')->get()]);
    }

    public function store(Request $request)
    {
        $client = new Client();
        $this->save($request, $client);
        return redirect()->route('admin.clients.index')->with('status', 'Référence ajoutée.');
    }

    public function edit(Client $client)
    {
        return view('admin.clients.form', ['client' => $client, 'sectors' => Sector::orderBy('position')->get()]);
    }

    public function update(Request $request, Client $client)
    {
        $this->save($request, $client);
        return redirect()->route('admin.clients.index')->with('status', 'Référence enregistrée.');
    }

    public function destroy(Client $client)
    {
        ImageUploader::delete($client->logo);
        $client->delete();
        return back()->with('status', 'Référence supprimée.');
    }

    /** Ordre d'affichage (glisser-déposer dans la liste). */
    public function reorder(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        foreach ($ids as $i => $id) {
            Client::whereKey($id)->update(['position' => $i + 1]);
        }
        \Illuminate\Support\Facades\Cache::forget('site.home_clients');
        return response()->json(['ok' => true]);
    }

    private function save(Request $request, Client $client): void
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'sector_id' => 'nullable|exists:sectors,id',
            'country' => 'nullable|string|max:80',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string|max:1000',
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:4096',
            'position' => 'nullable|integer|min:0',
        ], [], ['name' => 'nom', 'logo_file' => 'logo', 'sector_id' => 'secteur']);
        if ($request->hasFile('logo_file')) {
            ImageUploader::delete($client->logo);
            $img = ImageUploader::store($request->file('logo_file'), 'clients', 480);
            $data['logo'] = $img['path'];
            $data['logo_width'] = $img['width'];
            $data['logo_height'] = $img['height'];
        }
        unset($data['logo_file']);
        $data['on_home'] = $request->boolean('on_home', (bool) $client->on_home);   // logos non publiés : valeur conservée
        $data['is_active'] = $request->boolean('is_active');
        $data['position'] = $data['position'] ?? 0;
        $client->fill($data)->save();
    }
}
