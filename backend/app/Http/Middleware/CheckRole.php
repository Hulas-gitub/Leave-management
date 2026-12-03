<?php

namespace App\Http\Middleware;

use App\Models\Utilisateur;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Vérifie strictement si l'utilisateur connecté possède l'un des rôles requis.
     * Aucun rôle (pas même l'administrateur) ne contourne un contrôle explicite.
     *
     * Usage sur les routes :
     *   Route::middleware(['auth:sanctum', 'active', 'role:DRH'])->...
     *   Route::middleware(['auth:sanctum', 'active', 'role:DRH,Admin'])->...
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return new JsonResponse([
                'status'  => 'error',
                'message' => 'Non authentifié. Veuillez vous connecter pour accéder à cette ressource.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (empty($roles)) {
            return $next($request);
        }

        $userRoles = $this->extractUserRoles($user);

        if (! $this->userHasAnyRole($userRoles, $roles)) {
            return new JsonResponse([
                'status'  => 'error',
                'message' => 'Accès interdit : vous ne disposez pas des privilèges nécessaires pour cet espace.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }

    /**
     * Récupère les codes de rôle actifs et normalisés depuis role_utilisateur ou l'attribut role.
     *
     * @return array<int, string>
     */
    protected function extractUserRoles(mixed $user): array
    {
        if ($user instanceof Utilisateur && $user->exists) {
            return $user->roles()
                ->where('actif', true)
                ->pluck('roles.code')
                ->map(fn ($code) => Utilisateur::canonicalizeRole((string) $code))
                ->unique()
                ->values()
                ->all();
        }

        if (isset($user->role) && $user->role !== '') {
            return [Utilisateur::canonicalizeRole((string) $user->role)];
        }

        return [];
    }

    /**
     * @param  array<int, string>  $userRoles
     * @param  array<int, string>  $expectedRoles
     */
    protected function userHasAnyRole(array $userRoles, array $expectedRoles): bool
    {
        foreach ($expectedRoles as $expected) {
            if (in_array(Utilisateur::canonicalizeRole((string) $expected), $userRoles, true)) {
                return true;
            }
        }

        return false;
    }
}
