<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SessionUtilisateur;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    /**
     * Liste des sessions utilisateurs avec filtres et pagination.
     * Affiche uniquement les sessions du mois en cours pour optimiser les performances.
     */
    public function index(Request $request): JsonResponse
    {
        // Nettoyage automatique des sessions expirées AVANT tout
        $cleaned = SessionUtilisateur::query()
            ->whereNull('revoquee_le')
            ->where(function ($query) {
                $query->where('expire_le', '<', now())
                      ->orWhere('derniere_activite', '<', now()->subMinutes(90)); // Sessions inactives depuis 90 min
            })
            ->update([
                'revoquee_le' => now(),
                'revoquee_par' => null, // Marqué comme expiré automatiquement
            ]);

        // Nettoyage des sessions multiples par utilisateur (garder seulement la plus récente)
        $usersWithMultipleSessions = SessionUtilisateur::query()
            ->select('utilisateur_id')
            ->whereNull('revoquee_le')
            ->groupBy('utilisateur_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('utilisateur_id');

        foreach ($usersWithMultipleSessions as $userId) {
            // Garder la session la plus récente, révoquer les autres
            $latestSessionId = SessionUtilisateur::query()
                ->where('utilisateur_id', $userId)
                ->whereNull('revoquee_le')
                ->orderByDesc('debut')
                ->value('session_id');

            SessionUtilisateur::query()
                ->where('utilisateur_id', $userId)
                ->whereNull('revoquee_le')
                ->where('session_id', '!=', $latestSessionId)
                ->update([
                    'revoquee_le' => now(),
                    'revoquee_par' => null,
                ]);
        }

        $perPage = min(100, max(5, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('statut', ''));

        // Filtrer uniquement les sessions du mois en cours
        $debutMois = now()->startOfMonth();
        $finMois = now()->endOfMonth();

        $query = SessionUtilisateur::query()
            ->with(['utilisateur', 'revocateur'])
            ->whereBetween('debut', [$debutMois, $finMois])
            ->orderByDesc('debut');

        // Filtre par statut (actif / révoqué)
        if ($statusFilter !== '' && $statusFilter !== 'Tous') {
            if ($statusFilter === 'actif') {
                $query->whereNull('revoquee_le');
            } elseif ($statusFilter === 'revoque') {
                $query->whereNotNull('revoquee_le');
            }
        }

        // Recherche par nom, email de l'utilisateur
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->whereHas('utilisateur', function ($q) use ($like) {
                $q->where('nom', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $paginated = $query->paginate($perPage);
        $sessions = collect($paginated->items())->map(fn (SessionUtilisateur $s) => $this->formatSession($s))->values();

        // Calculer les statistiques
        $stats = [
            'total' => SessionUtilisateur::query()->count(),
            'actives' => SessionUtilisateur::query()->whereNull('revoquee_le')->count(),
            'revoquees' => SessionUtilisateur::query()->whereNotNull('revoquee_le')->count(),
        ];

        return response()->json([
            'status'  => 'success',
            'items'   => $sessions,
            'meta'    => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
            'stats'   => $stats,
        ]);
    }

    /**
     * Révoque une session spécifique.
     */
    public function revoke(Request $request, string $sessionId): JsonResponse
    {
        $session = SessionUtilisateur::query()->findOrFail($sessionId);

        if ($session->revoquee_le !== null) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Cette session est déjà révoquée.',
            ], 400);
        }

        $session->update([
            'revoquee_le'  => now(),
            'revoquee_par' => $request->user()->id,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Session révoquée avec succès.',
        ]);
    }

    /**
     * Révoque toutes les sessions d'un utilisateur spécifique.
     */
    public function revokeAllForUser(Request $request, int $userId): JsonResponse
    {
        $sessions = SessionUtilisateur::query()
            ->where('utilisateur_id', $userId)
            ->whereNull('revoquee_le')
            ->get();

        if ($sessions->isEmpty()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aucune session active à révoquer pour cet utilisateur.',
            ], 404);
        }

        SessionUtilisateur::query()
            ->where('utilisateur_id', $userId)
            ->whereNull('revoquee_le')
            ->update([
                'revoquee_le'  => now(),
                'revoquee_par' => $request->user()->id,
            ]);

        return response()->json([
            'status'  => 'success',
            'message' => "{$sessions->count()} session(s) révoquée(s) avec succès.",
        ]);
    }

    /**
     * Formate une session pour la réponse JSON.
     */
    protected function formatSession(SessionUtilisateur $session): array
    {
        $user = $session->utilisateur;

        // Pour les sessions actives, calculer la durée depuis le début de la session
        // Pour les sessions révoquées, calculer la durée totale (debut -> revoquee_le)
        if ($session->revoquee_le) {
            // Session terminée : durée totale
            $durationSeconds = $session->debut
                ? $session->revoquee_le->diffInSeconds($session->debut)
                : 0;
        } else {
            // Session active : durée depuis le début
            $durationSeconds = $session->debut
                ? now()->diffInSeconds($session->debut)
                : 0;
        }

        return [
            'id'               => $session->session_id,
            'utilisateur_id'   => $session->utilisateur_id,
            'utilisateur_nom'  => $user?->nom ?? 'Utilisateur supprimé',
            'utilisateur_email'=> $user?->email ?? null,
            'utilisateur_role' => $user?->role_code ?? null,
            'adresse_ip'       => $session->adresse_ip,
            'navigateur'       => $session->navigateur,
            'debut'            => $session->debut?->toIso8601String(),
            'derniere_activite'=> $session->derniere_activite?->toIso8601String(),
            'expire_le'        => $session->expire_le?->toIso8601String(),
            'revoquee_le'      => $session->revoquee_le?->toIso8601String(),
            'revoquee_par_nom' => $session->revocateur?->nom ?? null,
            'duree_secondes'   => max(0, $durationSeconds),
            'statut'           => $session->revoquee_le ? 'Révoquée' : 'En ligne',
        ];
    }
}
