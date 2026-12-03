<?php

namespace App\Http\Middleware;

use App\Models\Utilisateur;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Vérifie qu'un utilisateur possède au moins un des droits métier requis
     * (table `droits` / `droit_role`, ex. `demandes.approuver`, `ged.voir_medical`).
     *
     * Usage : Route::middleware(['auth:sanctum', 'active', 'permission:ged.voir_medical'])
     */
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return new JsonResponse([
                'status'  => 'error',
                'message' => 'Non authentifié.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (empty($permissions)) {
            return $next($request);
        }

        if ($user instanceof Utilisateur && $user->exists) {
            foreach ($permissions as $permission) {
                if ($user->hasPermission($permission)) {
                    return $next($request);
                }
            }
        }

        return new JsonResponse([
            'status'  => 'error',
            'message' => 'Accès interdit : vous ne disposez pas du droit requis pour cette opération.',
        ], Response::HTTP_FORBIDDEN);
    }
}
