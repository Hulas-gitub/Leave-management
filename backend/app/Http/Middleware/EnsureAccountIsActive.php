<?php

namespace App\Http\Middleware;

use App\Models\Utilisateur;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Vérifie à chaque requête authentifiée que le compte utilisateur est toujours actif,
     * non supprimé, non verrouillé et non expiré (même si le token Sanctum est encore valide).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return new JsonResponse([
                'status'  => 'error',
                'message' => 'Non authentifié.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($user instanceof Utilisateur) {
            if (! $user->email || ! preg_match('/^[^@\s]+@sgs-gabon\.com$/i', (string) $user->email)) {
                return new JsonResponse([
                    'status'  => 'error',
                    'message' => 'Accès refusé : seule une adresse professionnelle @sgs-gabon.com est autorisée.',
                ], Response::HTTP_FORBIDDEN);
            }

            if ($user->supprime || $user->statut !== 'actif') {
                return new JsonResponse([
                    'status'  => 'error',
                    'message' => 'Votre compte est désactivé, verrouillé ou expiré. Contactez l’administrateur.',
                ], Response::HTTP_FORBIDDEN);
            }

            if ($user->verrouille_jusqu_au && $user->verrouille_jusqu_au->isFuture()) {
                return new JsonResponse([
                    'status'  => 'error',
                    'message' => 'Compte temporairement verrouillé suite à plusieurs tentatives échouées.',
                ], Response::HTTP_FORBIDDEN);
            }

            if ($user->date_expiration && $user->date_expiration->lt(today())) {
                return new JsonResponse([
                    'status'  => 'error',
                    'message' => 'La validité de ce compte a expiré.',
                ], Response::HTTP_FORBIDDEN);
            }

            if ($user->hasRole('auditeur') && $user->accesAuditeur()->exists()) {
                $hasActiveWindow = $user->accesAuditeur()
                    ->whereNull('revoque_le')
                    ->whereDate('date_debut', '<=', today())
                    ->whereDate('date_fin', '>=', today())
                    ->exists();

                if (! $hasActiveWindow) {
                    return new JsonResponse([
                        'status'  => 'error',
                        'message' => 'Votre mandat d’accès auditeur est expiré ou révoqué.',
                    ], Response::HTTP_FORBIDDEN);
                }
            }
        }

        return $next($request);
    }
}
