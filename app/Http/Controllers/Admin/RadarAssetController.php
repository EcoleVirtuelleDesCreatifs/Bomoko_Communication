<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RadarAsset;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Référentiel de BOMOKO : pièces, références, partenaires et inscriptions fournisseurs. Fichiers privés, jamais dans le dossier public. */
class RadarAssetController extends Controller
{
    public function index(Request $request)
    {
        $assets = RadarAsset::visibleTo($request->user())->with('owner')->withCount('tenders')->when($request->query('type'), fn ($q, $c) => $q->where('category', $c))
            ->orderByRaw('expires_at is null')->orderBy('expires_at')->orderBy('title')->get();
        return view('admin.veille.assets', ['assets' => $assets]);
    }

    public function create()
    {
        return $this->form(new RadarAsset(['category' => 'legal', 'confidential' => true]));
    }

    public function edit(RadarAsset $asset)
    {
        return $this->form($asset);
    }

    private function form(RadarAsset $asset)
    {
        return view('admin.veille.asset-form', ['asset' => $asset, 'users' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id')]);
    }

    public function save(Request $request, ?RadarAsset $asset = null)
    {
        $asset ??= new RadarAsset();
        $data = $request->validate([
            'category' => 'required|in:' . implode(',', array_keys(RadarAsset::CATEGORIES)), 'title' => 'required|string|max:190', 'version' => 'nullable|string|max:40', 'status' => 'nullable|in:' . implode(',', array_keys(RadarAsset::STATUSES)),
            'owner_id' => 'nullable|exists:users,id', 'expires_at' => 'nullable|date', 'countries' => 'nullable|string|max:190', 'url' => 'nullable|url:http,https|max:500', 'note' => 'nullable|string|max:5000',
            'file' => 'nullable|file|max:15360|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,jpg,jpeg,png,zip',
        ], [], ['title' => 'intitulé', 'file' => 'fichier', 'expires_at' => 'date d\'expiration']);
        unset($data['file']);
        $asset->fill($data + ['confidential' => $request->boolean('confidential')]);
        if ($file = $request->file('file')) {
            $old = $asset->path;
            $asset->fill(['path' => $file->store('radar', 'local'), 'filename' => Str::limit(basename($file->getClientOriginalName()), 185, '')]);
            if ($old) {
                Storage::disk('local')->delete($old);
            }
        }
        $asset->save();
        return redirect()->route('admin.veille.assets.index')->with('status', 'Élément enregistré.');
    }

    public function download(Request $request, RadarAsset $asset)
    {
        abort_if($asset->confidential && !$request->user()->radar('documents'), 403);
        abort_unless($asset->path && Storage::disk('local')->exists($asset->path), 404);
        return Storage::disk('local')->download($asset->path, $asset->filename);
    }

    public function destroy(RadarAsset $asset)
    {
        if ($asset->path) {
            Storage::disk('local')->delete($asset->path);
        }
        $asset->delete();
        return redirect()->route('admin.veille.assets.index')->with('status', 'Élément supprimé.');
    }
}
