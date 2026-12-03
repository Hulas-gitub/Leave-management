<?php

namespace App\Services;

use App\Models\JournalAudit;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditService
{
    /**
     * Enregistre une entrée immuable et chaînée par empreinte SHA-256 dans `journal_audit`.
     */
    public function log(
        string $action,
        ?Utilisateur $utilisateur = null,
        ?string $role = null,
        ?string $objetType = null,
        ?string $objetCle = null,
        ?array $avant = null,
        ?array $apres = null,
        ?Request $request = null,
    ): JournalAudit {
        return DB::transaction(function () use ($action, $utilisateur, $role, $objetType, $objetCle, $avant, $apres, $request) {
            $last = JournalAudit::query()->orderByDesc('id')->lockForUpdate()->first();
            $empreintePrecedente = $last ? $last->empreinte : str_repeat('0', 64);

            $resolvedRole = $role
                ?? ($utilisateur?->roles()->pluck('roles.code')->first())
                ?? 'anonyme';

            $poste = $request ? substr((string) ($request->ip() ?? 'inconnu'), 0, 100) : 'systeme';
            $horodatage = now()->utc();

            $payload = json_encode([
                'horodatage' => $horodatage->format('Y-m-d H:i:s.u'),
                'utilisateur_id' => $utilisateur?->id,
                'role' => $resolvedRole,
                'poste' => $poste,
                'action' => $action,
                'objet_type' => $objetType,
                'objet_cle' => $objetCle,
                'avant' => $avant,
                'apres' => $apres,
                'empreinte_precedente' => $empreintePrecedente,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $empreinte = hash('sha256', (string) $payload);

            return JournalAudit::create([
                'horodatage' => $horodatage,
                'utilisateur_id' => $utilisateur?->id,
                'role' => substr((string) $resolvedRole, 0, 30),
                'poste' => $poste,
                'action' => substr($action, 0, 60),
                'objet_type' => $objetType,
                'objet_cle' => $objetCle,
                'avant' => $avant,
                'apres' => $apres,
                'empreinte' => $empreinte,
                'empreinte_precedente' => $empreintePrecedente,
            ]);
        });
    }
}
