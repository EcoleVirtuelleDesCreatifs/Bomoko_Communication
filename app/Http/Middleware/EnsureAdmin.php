<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Réserve une zone aux administrateurs (utilisateurs, paramètres, redirections). */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Accès réservé aux administrateurs.');
        return $next($request);
    }
}
