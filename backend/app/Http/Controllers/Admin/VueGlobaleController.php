<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\DemandeConge;
use App\Models\JournalAudit;
use App\Models\Role;
use App\Models\Sauvegarde;
use App\Models\SessionUtilisateur;
use App\Models\TachePlanifiee;
use App\Models\TentativeConnexion;
use App\Models\UniteOrganisation;
use App\Models\Utilisateur;
use App\Models\ZoneAffectation;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class VueGlobaleController extends Controller
{
    /**
     * Retourne les indicateurs techniques, graphiques et journaux temps réel pour l'Administrateur.
     */
    public function index(): JsonResponse
    {
        $start = microtime(true);
        $dbConnected = true;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbConnected = false;
        }
        $dbLatencyMs = (int) max(1, round((microtime(true) - $start) * 1000));

        // 1. Comptes utilisateurs
        $baseUsers = Utilisateur::query()->where('supprime', false);
        $totalUsers = (clone $baseUsers)->count();
        $activeUsers = (clone $baseUsers)->where('statut', 'actif')->count();
        $lockedUsers = (clone $baseUsers)->where('statut', 'verrouille')->count();
        $disabledUsers = (clone $baseUsers)->whereIn('statut', ['desactive', 'expire'])->count();
        $expiredPasswordUsers = (clone $baseUsers)
            ->whereNotNull('mot_de_passe_expire_le')
            ->where('mot_de_passe_expire_le', '<=', now())
            ->count();

        // 2. Sessions actives en temps réel
        $activeSessions = SessionUtilisateur::query()
            ->whereNull('revoquee_le')
            ->where('expire_le', '>', now())
            ->count();

        // 3. Tentatives de connexion (24h + 7 derniers jours)
        $failed24h = TentativeConnexion::query()
            ->where('succes', false)
            ->where('cree_le', '>=', now()->subDay())
            ->count();

        $since7d = now()->subDays(6)->startOfDay();
        $rawAttempts = TentativeConnexion::query()
            ->selectRaw('DATE(cree_le) as jour, SUM(CASE WHEN succes = 1 THEN 1 ELSE 0 END) as reussies, SUM(CASE WHEN succes = 0 THEN 1 ELSE 0 END) as echecs')
            ->where('cree_le', '>=', $since7d)
            ->groupBy('jour')
            ->get()
            ->keyBy('jour');

        $connexions7j = [];
        $disponibilite7j = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->toDateString();
            $row = $rawAttempts->get($key);
            $reussies = (int) ($row->reussies ?? 0);
            $echecs = (int) ($row->echecs ?? 0);
            $totalDay = $reussies + $echecs;
            // Disponibilité calculée (100% si sain, légère variation selon incidents/échecs du jour)
            $availability = $dbConnected
                ? ($totalDay > 0 ? round(max(99.90, 100 - min(0.08, ($echecs / $totalDay) * 0.05)), 2) : 100.00)
                : 99.90;

            $connexions7j[] = [
                'date'     => $key,
                'label'    => $day->translatedFormat('d M'),
                'reussies' => $reussies,
                'echecs'   => $echecs,
            ];
            $disponibilite7j[] = [
                'day'          => $day->format('d'),
                'label'        => $day->translatedFormat('d M Y'),
                'availability' => $availability,
            ];
        }

        // 4. Répartition des comptes par rôle
        $roles = Role::query()
            ->where('actif', true)
            ->orderBy('libelle')
            ->get(['code', 'libelle']);

        $repartitionRoles = $roles->map(function (Role $role) {
            $count = Utilisateur::query()
                ->where('supprime', false)
                ->where(function ($q) use ($role) {
                    $q->where('role_code', $role->code)
                        ->orWhereHas('roles', fn ($rq) => $rq->where('roles.code', $role->code));
                })
                ->count();

            return [
                'code'    => $role->code,
                'libelle' => $role->libelle,
                'total'   => $count,
            ];
        })->values();

        // 5. Référentiels organisationnels
        $unites = UniteOrganisation::query()
            ->where('supprime', false)
            ->where('actif', true)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $organisation = [
            'directions' => (int) ($unites['direction'] ?? 0),
            'agences'    => (int) ($unites['agence'] ?? 0),
            'services'   => (int) ($unites['service'] ?? 0),
            'zones'      => ZoneAffectation::query()->where('actif', true)->count(),
        ];

        // 5b. Statistiques annuelles (année en cours) pour le diagramme circulaire
        $currentYear = now()->year;
        $agentsTotal = Agent::query()
            ->where('supprime', false)
            ->where('statut', 'actif')
            ->count();
        $demandesAnnee = DemandeConge::query()
            ->where('supprime', false)
            ->whereYear('date_debut', $currentYear)
            ->count();
        $agentsEnConge = DemandeConge::query()
            ->where('supprime', false)
            ->whereYear('date_debut', $currentYear)
            ->whereIn('statut', ['approuvee', 'en_cours'])
            ->distinct('matricule')
            ->count('matricule');

        // 5c. Répartition des agents par direction, service et zone
        $agentsEnDirection = Agent::query()
            ->join('unites_organisation as u', 'agents.unite_code', '=', 'u.code')
            ->where('agents.supprime', false)
            ->where('agents.statut', 'actif')
            ->where('u.type', 'direction')
            ->count();

        $agentsEnService = Agent::query()
            ->join('unites_organisation as u', 'agents.unite_code', '=', 'u.code')
            ->where('agents.supprime', false)
            ->where('agents.statut', 'actif')
            ->where('u.type', 'service')
            ->count();

        $agentsEnZone = Agent::query()
            ->where('supprime', false)
            ->where('statut', 'actif')
            ->whereNotNull('zone_code')
            ->count();

        $agentsParDirection = $agentsEnDirection;
        $agentsParService = $agentsEnService;
        $agentsParZone = $agentsEnZone;

        // 6. Dernière sauvegarde
        $lastBackup = Sauvegarde::query()->orderByDesc('debut')->first();

        // 7. Tâches planifiées
        $tasks = TachePlanifiee::query()
            ->orderBy('code')
            ->get(['code', 'libelle', 'frequence', 'derniere_execution', 'dernier_statut', 'actif']);

        // 8. Derniers événements d'audit
        $audits = JournalAudit::query()
            ->with('utilisateur:id,nom,email')
            ->orderByDesc('horodatage')
            ->limit(6)
            ->get(['id', 'horodatage', 'utilisateur_id', 'role', 'action', 'objet_type', 'objet_cle'])
            ->map(fn (JournalAudit $entry) => [
                'id'         => $entry->id,
                'horodatage' => $entry->horodatage ? Carbon::parse($entry->horodatage)->toIso8601String() : null,
                'acteur'     => $entry->utilisateur?->nom ?? 'Système',
                'role'       => $entry->role,
                'action'     => $entry->action,
                'objet_type' => $entry->objet_type,
                'objet_cle'  => $entry->objet_cle,
            ]);

        return response()->json([
            'status'       => 'success',
            'generated_at' => now()->toIso8601String(),
            'kpis'         => [
                'db_connected'            => $dbConnected,
                'db_latency_ms'           => $dbLatencyMs,
                'utilisateurs_total'      => $totalUsers,
                'utilisateurs_actifs'     => $activeUsers,
                'utilisateurs_verrouilles'=> $lockedUsers,
                'utilisateurs_desactives' => $disabledUsers,
                'utilisateurs_mdp_expire' => $expiredPasswordUsers,
                'sessions_actives'        => $activeSessions,
                'echecs_24h'              => $failed24h,
                'sauvegarde_statut'       => $lastBackup?->statut ?? 'aucune',
                'sauvegarde_date'         => $lastBackup?->debut?->toIso8601String(),
            ],
            'organisation'      => $organisation,
            'statistiques_annee'=> [
                'annee'           => $currentYear,
                'agents_total'    => $agentsTotal,
                'demandes_annee'  => $demandesAnnee,
                'agents_en_conge' => $agentsEnConge,
            ],
            'agents_repartition' => [
                'direction' => $agentsParDirection,
                'service'   => $agentsParService,
                'zone'      => $agentsParZone,
            ],
            'disponibilite_7j'  => $disponibilite7j,
            'connexions_7j'     => $connexions7j,
            'repartition_roles' => $repartitionRoles,
            'taches_planifiees' => $tasks,
            'derniers_audits'   => $audits,
        ]);
    }
}
