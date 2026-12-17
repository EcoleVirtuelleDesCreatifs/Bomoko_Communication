<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\InvitationMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Invitation d'un utilisateur : lien personnel, valable 7 jours et une seule fois, pour choisir son mot de passe. */
class InvitationController extends Controller
{
    /** Envoie l'invitation ; si l'e-mail ne peut pas partir, le lien est donné à l'administrateur pour le transmettre. */
    public static function invite(User $user, string $by): RedirectResponse
    {
        $url = route('admin.invitation', [$user, Password::broker('invitations')->createToken($user)]);
        $back = redirect()->route('admin.utilisateurs.index');
        $sent = config('mail.default') !== 'log';       // « log » : aucun e-mail ne part réellement
        $reason = "L'envoi d'e-mails n'est pas configuré sur le serveur (MAIL_MAILER=log dans .env).";
        if ($sent) {
            try {
                Mail::to($user->email)->send(new InvitationMail($user, $url, $by));
            } catch (\Throwable $e) {
                Log::error("Invitation non envoyée à {$user->email} : " . $e->getMessage());
                $sent = false;
                $reason = 'Réponse de la messagerie : ' . Str::limit($e->getMessage(), 300);
            }
        }
        return $sent
            ? $back->with('status', "Invitation envoyée à {$user->email}.")
            : $back->with('invitation', ['email' => $user->email, 'url' => $url, 'reason' => $reason]);
    }

    public function resend(Request $request, User $user)
    {
        abort_if($user->last_login_at || !$user->is_active, 422, 'Ce compte est déjà utilisé ou désactivé.');
        return self::invite($user, $request->user()->name);
    }

    public function show(string $user, string $token)
    {
        return view('admin.auth.invitation', ['user' => $this->invited($user, $token), 'token' => $token]);
    }

    public function accept(Request $request, string $user, string $token)
    {
        $account = $this->invited($user, $token);
        if (!$account) {
            return redirect()->route('admin.invitation', [$user, $token]);
        }
        $data = $request->validate(['password' => 'required|string|min:8|max:72|confirmed'], [], ['password' => 'mot de passe']);
        $account->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60), 'last_login_at' => now()])->save();
        Password::broker('invitations')->deleteToken($account);
        Auth::login($account);
        $request->session()->regenerate();
        return redirect()->route('admin.dashboard')->with('status', "Bienvenue {$account->name}, votre mot de passe est enregistré.");
    }

    private function invited(string $id, string $token): ?User
    {
        $user = User::where('is_active', true)->find($id);
        return $user && Password::broker('invitations')->tokenExists($user, $token) ? $user : null;
    }
}
