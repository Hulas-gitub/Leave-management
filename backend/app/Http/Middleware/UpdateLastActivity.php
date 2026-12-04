<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastActivity
{
    /**
     * Met à jour la dernière activité de la session utilisateur à chaque requête authentifiée.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Mettre à jour seulement pour les requêtes authentifiées via Sanctum
        if ($request->user() && $request->bearerToken()) {
            $token = $request->user()->currentAccessToken();

            if ($token) {
                $sessionId = 'sanctum_' . $token->accessToken->id;

                // Mise à jour asynchrone de la dernière activité (non bloquante)
                DB::table('sessions_utilisateur')
                    ->where('session_id', $sessionId)
                    ->whereNull('revoquee_le')
                    ->update([
                        'derniere_activite' => now(),
                    ]);
            }
        }

        return $response;
    }
}
