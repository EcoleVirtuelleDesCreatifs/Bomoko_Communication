<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'editor', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        User::create($this->validated($request, new User()));
        return redirect()->route('admin.utilisateurs.index')->with('status', 'Utilisateur créé.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        if ($user->id === $request->user()->id) {
            $data['role'] = 'admin';      // on ne peut pas se retirer ses propres droits
            $data['is_active'] = true;
        }
        $user->update($data);
        return redirect()->route('admin.utilisateurs.index')->with('status', 'Utilisateur enregistré.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas supprimer votre propre compte.');
        $user->delete();
        return back()->with('status', 'Utilisateur supprimé.');
    }

    private function validated(Request $request, User $u): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($u->id)],
            'role' => 'required|in:admin,editor',
            'password' => [$u->exists ? 'nullable' : 'required', 'confirmed', Password::min(10)->letters()->numbers()],
        ], [], ['name' => 'nom', 'role' => 'rôle', 'password' => 'mot de passe']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
