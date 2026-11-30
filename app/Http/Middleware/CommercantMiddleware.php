<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CommercantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Vérifier que l'utilisateur est connecté.
        if (!$request->user()) {
            return redirect()->route('login');
        }

        // Réserver cet espace aux commerçants.
        if ($request->user()->role !== 'commercant') {
            abort(
                403,
                'Accès réservé aux commerçants.'
            );
        }

        // Vérifier que le compte possède une boutique.
        if (!$request->user()->boutique) {
            abort(
                403,
                'Aucune boutique associée à ce compte.'
            );
        }

        return $next($request);
    }
}
