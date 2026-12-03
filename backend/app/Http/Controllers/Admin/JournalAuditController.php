<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JournalAuditController extends Controller
{
    /**
     * Liste paginée et filtrée du journal d'audit.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(5, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $query = JournalAudit::query()
            ->with('utilisateur:id,nom,email,matricule')
            ->whereBetween('horodatage', [$startOfMonth, $endOfMonth])
            ->orderByDesc('horodatage')
            ->orderByDesc('id');

        if ($roleFilter !== '' && $roleFilter !== 'Tous') {
            $query->where('role', $roleFilter);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('action', 'like', $like)
                    ->orWhere('role', 'like', $like)
                    ->orWhere('objet_type', 'like', $like)
                    ->orWhere('objet_cle', 'like', $like)
                    ->orWhere('poste', 'like', $like)
                    ->orWhereHas('utilisateur', function ($uq) use ($like) {
                        $uq->where('nom', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('matricule', 'like', $like);
                    });
            });
        }

        $paginated = $query->paginate($perPage);

        $items = collect($paginated->items())->map(function (JournalAudit $entry) {
            return [
                'id'         => $entry->id,
                'horodatage' => $entry->horodatage ? Carbon::parse($entry->horodatage)->toIso8601String() : null,
                'acteur'     => $entry->utilisateur?->nom ?? 'Système',
                'email'      => $entry->utilisateur?->email,
                'matricule'  => $entry->utilisateur?->matricule,
                'role'       => $entry->role,
                'poste'      => $entry->poste,
                'action'     => $entry->action,
                'objet_type' => $entry->objet_type,
                'objet_cle'  => $entry->objet_cle,
                'avant'      => $entry->avant,
                'apres'      => $entry->apres,
                'empreinte'  => $entry->empreinte,
            ];
        })->values();

        $totalMonth = JournalAudit::query()
            ->whereBetween('horodatage', [$startOfMonth, $endOfMonth])
            ->count();
        $todayCount = JournalAudit::query()->whereDate('horodatage', today())->count();
        $roles = JournalAudit::query()
            ->whereBetween('horodatage', [$startOfMonth, $endOfMonth])
            ->distinct()
            ->orderBy('role')
            ->pluck('role')
            ->values();

        return response()->json([
            'status' => 'success',
            'items'  => $items,
            'meta'   => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
            'stats'  => [
                'total'             => $totalMonth,
                'aujourd_hui'       => $todayCount,
                'mois_en_cours'     => now()->translatedFormat('F Y'),
                'roles_disponibles' => $roles,
            ],
        ]);
    }

    /**
     * Vérifie le chaînage cryptographique (empreinte_precedente -> empreinte) du journal d'audit.
     */
    public function verifyIntegrity(): JsonResponse
    {
        $previousHash = null;
        $checked = 0;
        $brokenAtId = null;

        JournalAudit::query()
            ->orderBy('id')
            ->select(['id', 'empreinte', 'empreinte_precedente'])
            ->chunk(500, function ($rows) use (&$previousHash, &$checked, &$brokenAtId) {
                foreach ($rows as $row) {
                    $checked++;
                    if ($previousHash !== null && $row->empreinte_precedente !== $previousHash) {
                        $brokenAtId = $row->id;
                        return false;
                    }
                    $previousHash = $row->empreinte;
                }
                return true;
            });

        $intact = $brokenAtId === null;

        return response()->json([
            'status'        => $intact ? 'success' : 'error',
            'intact'        => $intact,
            'checked_count' => $checked,
            'broken_at_id'  => $brokenAtId,
            'message'       => $intact
                ? "Chaîne d’intégrité vérifiée sur {$checked} entrée(s) : aucune altération détectée."
                : "Rupture de chaîne d’intégrité détectée à l’enregistrement #{$brokenAtId}.",
        ]);
    }
}
