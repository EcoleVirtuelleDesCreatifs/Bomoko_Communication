<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Déconnecte immédiatement un compte désactivé, même si sa session est encore ouverte. */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && !($request->user()->is_active ?? true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')->withErrors(['email' => 'Ce compte est désactivé.']);
        }
        return $next($request);
    }
}
