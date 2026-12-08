<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use App\Support\ImageUploader;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index()
    {
        return view('admin.team.index', ['members' => TeamMember::orderBy('position')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.team.form', ['member' => new TeamMember(['is_active' => true, 'position' => TeamMember::max('position') + 1])]);
    }

    public function store(Request $request)
    {
        $m = new TeamMember();
        $this->save($request, $m);
        return redirect()->route('admin.equipe.index')->with('status', 'Membre ajouté.');
    }

    public function edit(TeamMember $member)
    {
        return view('admin.team.form', compact('member'));
    }

    public function update(Request $request, TeamMember $member)
    {
        $this->save($request, $member);
        return redirect()->route('admin.equipe.index')->with('status', 'Fiche enregistrée.');
    }

    public function destroy(TeamMember $member)
    {
        ImageUploader::delete($member->photo);
        $member->delete();
        return back()->with('status', 'Membre retiré.');
    }

    private function save(Request $request, TeamMember $m): void
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'role' => 'required|string|max:120',
            'bio' => 'nullable|string|max:1200',
            'linkedin' => 'nullable|url|max:255',
            'email' => 'nullable|email|max:160',
            'photo_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'position' => 'nullable|integer|min:0',
        ], [], ['name' => 'nom', 'role' => 'fonction', 'photo_file' => 'portrait']);
        if ($request->hasFile('photo_file')) {
            ImageUploader::delete($m->photo);
            $data['photo'] = ImageUploader::store($request->file('photo_file'), 'equipe', 800)['path'];
        } elseif ($request->boolean('remove_photo')) {
            ImageUploader::delete($m->photo);
            $data['photo'] = null;
        }
        unset($data['photo_file']);
        $data['is_active'] = $request->boolean('is_active');
        $data['position'] = $data['position'] ?? 0;
        $m->fill($data)->save();
    }
}
