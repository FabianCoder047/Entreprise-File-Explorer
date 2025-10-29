<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class isAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Vérifier si l'utilisateur est authentifié et a le rôle d'administrateur
        if (!$user || $user->role !== 'Directeur') {
            return response()->json(['message' => 'Accès refusé. Vous devez être administrateur.'], 403);
        }

        return $next($request);
    }
}
