<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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
        // Mot de passe aléatoire, jamais communiqué : l'invité choisit le sien grâce au lien reçu par e-mail
        $user = User::create($this->validated($request, new User()) + ['password' => Str::random(40)]);
        return $user->is_active
            ? InvitationController::invite($user, $request->user()->name)
            : redirect()->route('admin.utilisateurs.index')->with('status', 'Utilisateur créé, compte désactivé : aucune invitation envoyée.');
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
            'radar_role' => ['sometimes', 'nullable', Rule::in(array_keys(User::RADAR_ROLES))],
            'password' => $u->exists ? 'nullable|string|min:8|max:72|confirmed' : 'exclude',
        ], [], ['name' => 'nom', 'role' => 'rôle', 'password' => 'mot de passe']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
