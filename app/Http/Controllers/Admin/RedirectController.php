<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class RedirectController extends Controller
{
    public function index()
    {
        return view('admin.redirects.index', ['redirects' => Redirect::orderBy('from_path')->paginate(50)]);
    }

    public function create(Request $request)
    {
        return view('admin.redirects.form', ['redirect' => new Redirect(['from_path' => $request->query('depuis'), 'status_code' => 301, 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, new Redirect());
        Redirect::create($data);
        NotFoundLog::where('path', $data['from_path'])->delete();
        Cache::forget('redirects.map');
        return redirect()->route('admin.redirections.index')->with('status', 'Redirection créée.');
    }

    public function edit(Redirect $redirect)
    {
        return view('admin.redirects.form', compact('redirect'));
    }

    public function update(Request $request, Redirect $redirect)
    {
        $redirect->update($this->validated($request, $redirect));
        Cache::forget('redirects.map');
        return redirect()->route('admin.redirections.index')->with('status', 'Redirection enregistrée.');
    }

    public function destroy(Redirect $redirect)
    {
        $redirect->delete();
        Cache::forget('redirects.map');
        return back()->with('status', 'Redirection supprimée.');
    }

    private function validated(Request $request, Redirect $r): array
    {
        $request->merge(['from_path' => Redirect::normalize((string) $request->from_path)]);
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:255', 'not_in:/', Rule::unique('redirects', 'from_path')->ignore($r->id)],
            'to_url' => 'required|string|max:255',
            'status_code' => 'required|in:301,302',
        ], ['from_path.not_in' => "La page d'accueil ne peut pas être redirigée."], ['from_path' => 'ancienne adresse', 'to_url' => 'nouvelle adresse']);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
