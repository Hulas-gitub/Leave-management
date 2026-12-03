<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Poste;
use App\Models\UniteOrganisation;
use App\Models\Utilisateur;
use App\Models\ZoneAffectation;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class OrganisationController extends Controller
{
    public function __construct(
        protected AuditService $audit
    ) {}

    /**
     * Retourne toutes les entités organisationnelles (directions, agences, services, zones, postes).
     */
    public function index(): JsonResponse
    {
        $unites = UniteOrganisation::query()
            ->where('supprime', false)
            ->orderBy('ordre_affichage')
            ->orderBy('libelle')
            ->get(['code', 'parent_code', 'type', 'libelle', 'ordre_affichage', 'actif']);

        return response()->json([
            'status'     => 'success',
            'directions' => $unites->where('type', 'direction')->values(),
            'agences'    => $unites->where('type', 'agence')->values(),
            'services'   => $unites->where('type', 'service')->values(),
            'zones'      => ZoneAffectation::query()
                ->orderBy('ordre_affichage')
                ->orderBy('libelle')
                ->get(['code', 'libelle', 'ordre_affichage', 'actif']),
            'postes'     => Poste::query()
                ->orderBy('libelle')
                ->get(['id', 'libelle', 'actif']),
        ]);
    }

    /**
     * Crée une direction, une agence ou un service.
     */
    public function storeUnite(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'            => ['nullable', 'string', 'max:30', 'unique:unites_organisation,code'],
            'type'            => ['required', 'in:direction,agence,service'],
            'libelle'         => ['required', 'string', 'max:150'],
            'parent_code'     => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'ordre_affichage' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], $this->validationMessages());

        if ($validated['type'] === 'direction' && empty(trim((string) ($validated['code'] ?? '')))) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Le code est obligatoire pour une direction.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $code = ! empty(trim((string) ($validated['code'] ?? '')))
            ? strtoupper(trim($validated['code']))
            : $this->generateUniqueUniteCode($validated['type'], $validated['libelle']);

        $nextOrder = (int) UniteOrganisation::query()
            ->where('type', $validated['type'])
            ->where('supprime', false)
            ->max('ordre_affichage') + 1;

        $unite = UniteOrganisation::create([
            'code'            => $code,
            'type'            => $validated['type'],
            'libelle'         => trim($validated['libelle']),
            'parent_code'     => $validated['parent_code'] ?: null,
            'ordre_affichage' => isset($validated['ordre_affichage']) ? (int) $validated['ordre_affichage'] : $nextOrder,
            'actif'           => true,
            'supprime'        => false,
        ]);

        $this->audit->log(
            'creation_unite_organisation',
            $request->user(),
            null,
            'unite_organisation',
            $unite->code,
            null,
            $unite->only(['code', 'type', 'libelle', 'parent_code']),
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => ucfirst($unite->type) . ' créé(e) avec succès.',
            'unite'   => $unite,
        ], Response::HTTP_CREATED);
    }

    /**
     * Met à jour une direction, une agence ou un service.
     */
    public function updateUnite(Request $request, string $code): JsonResponse
    {
        $unite = UniteOrganisation::query()
            ->where('code', $code)
            ->where('supprime', false)
            ->firstOrFail();

        $validated = $request->validate([
            'code'            => ['nullable', 'string', 'max:30', 'unique:unites_organisation,code,' . $unite->code . ',code'],
            'libelle'         => ['required', 'string', 'max:150'],
            'parent_code'     => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'ordre_affichage' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'actif'           => ['nullable', 'boolean'],
        ]);

        $newCode = ! empty(trim((string) ($validated['code'] ?? '')))
            ? strtoupper(trim($validated['code']))
            : $unite->code;

        if ($newCode !== $unite->code && UniteOrganisation::query()->where('parent_code', $unite->code)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Impossible de modifier le code tant que des agences ou services y sont rattachés.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (! empty($validated['parent_code']) && in_array($validated['parent_code'], [$unite->code, $newCode], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Une unité ne peut pas être son propre parent.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $unite->forceFill([
            'code'            => $newCode,
            'libelle'         => trim($validated['libelle']),
            'parent_code'     => $validated['parent_code'] ?: null,
            'ordre_affichage' => (int) ($validated['ordre_affichage'] ?? $unite->ordre_affichage),
            'actif'           => array_key_exists('actif', $validated) ? (bool) $validated['actif'] : $unite->actif,
        ])->save();

        $this->audit->log(
            'modification_unite_organisation',
            $request->user(),
            null,
            'unite_organisation',
            $unite->code,
            null,
            $unite->only(['code', 'type', 'libelle', 'parent_code', 'actif']),
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => ucfirst($unite->type) . ' mis(e) à jour avec succès.',
            'unite'   => $unite,
        ]);
    }

    /**
     * Archive une unité d'organisation si elle n'est plus rattachée à des agents/enfants.
     */
    public function destroyUnite(Request $request, string $code): JsonResponse
    {
        $unite = UniteOrganisation::query()
            ->where('code', $code)
            ->where('supprime', false)
            ->firstOrFail();

        $hasChildren = UniteOrganisation::query()
            ->where('parent_code', $unite->code)
            ->where('supprime', false)
            ->exists();
        $hasAgents = Agent::query()->where('unite_code', $unite->code)->where('supprime', false)->exists();
        $hasUsers = Utilisateur::query()
            ->where('supprime', false)
            ->where(fn ($q) => $q
                ->where('direction_code', $unite->code)
                ->orWhere('agence_code', $unite->code)
                ->orWhere('service_code', $unite->code))
            ->exists();

        if ($hasChildren || $hasAgents || $hasUsers) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Suppression impossible : cette unité est rattachée à des sous-unités, agents ou utilisateurs.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $unite->forceFill(['actif' => false, 'supprime' => true])->save();

        $this->audit->log(
            'suppression_unite_organisation',
            $request->user(),
            null,
            'unite_organisation',
            $unite->code,
            null,
            null,
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => ucfirst($unite->type) . ' archivé(e) avec succès.',
        ]);
    }

    /**
     * Crée une zone d'affectation.
     */
    public function storeZone(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'            => ['required', 'string', 'max:20', 'unique:zones_affectation,code'],
            'libelle'         => ['required', 'string', 'max:100', 'unique:zones_affectation,libelle'],
            'ordre_affichage' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], $this->validationMessages());

        $nextOrder = (int) ZoneAffectation::query()->max('ordre_affichage') + 1;

        $zone = ZoneAffectation::create([
            'code'            => strtoupper(trim($validated['code'])),
            'libelle'         => trim($validated['libelle']),
            'ordre_affichage' => isset($validated['ordre_affichage']) ? (int) $validated['ordre_affichage'] : $nextOrder,
            'actif'           => true,
        ]);

        $this->audit->log(
            'creation_zone_affectation',
            $request->user(),
            null,
            'zone_affectation',
            $zone->code,
            null,
            $zone->only(['code', 'libelle']),
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Zone d’affectation créée avec succès.',
            'zone'    => $zone,
        ], Response::HTTP_CREATED);
    }

    /**
     * Met à jour une zone d'affectation.
     */
    public function updateZone(Request $request, string $code): JsonResponse
    {
        $zone = ZoneAffectation::query()->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'code'            => ['nullable', 'string', 'max:20', 'unique:zones_affectation,code,' . $zone->code . ',code'],
            'libelle'         => ['required', 'string', 'max:100', 'unique:zones_affectation,libelle,' . $zone->code . ',code'],
            'ordre_affichage' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'actif'           => ['nullable', 'boolean'],
        ]);

        $newCode = ! empty(trim((string) ($validated['code'] ?? '')))
            ? strtoupper(trim($validated['code']))
            : $zone->code;

        $zone->forceFill([
            'code'            => $newCode,
            'libelle'         => trim($validated['libelle']),
            'ordre_affichage' => (int) ($validated['ordre_affichage'] ?? $zone->ordre_affichage),
            'actif'           => array_key_exists('actif', $validated) ? (bool) $validated['actif'] : $zone->actif,
        ])->save();

        $this->audit->log(
            'modification_zone_affectation',
            $request->user(),
            null,
            'zone_affectation',
            $zone->code,
            null,
            $zone->only(['code', 'libelle', 'actif']),
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Zone d’affectation mise à jour avec succès.',
            'zone'    => $zone,
        ]);
    }

    /**
     * Crée un poste dans le référentiel.
     */
    public function storePoste(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'libelle' => ['required', 'string', 'max:200', 'unique:postes,libelle'],
        ]);

        $poste = Poste::create([
            'libelle' => trim($validated['libelle']),
            'actif'   => true,
        ]);

        $this->audit->log(
            'creation_poste',
            $request->user(),
            null,
            'poste',
            (string) $poste->id,
            null,
            $poste->only(['id', 'libelle']),
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Poste créé avec succès.',
            'poste'   => $poste,
        ], Response::HTTP_CREATED);
    }

    /**
     * Met à jour un poste dans le référentiel.
     */
    public function updatePoste(Request $request, int $id): JsonResponse
    {
        $poste = Poste::query()->findOrFail($id);

        $validated = $request->validate([
            'libelle' => ['required', 'string', 'max:200', 'unique:postes,libelle,' . $poste->id],
            'actif'   => ['nullable', 'boolean'],
        ]);

        $poste->forceFill([
            'libelle' => trim($validated['libelle']),
            'actif'   => array_key_exists('actif', $validated) ? (bool) $validated['actif'] : $poste->actif,
        ])->save();

        $this->audit->log(
            'modification_poste',
            $request->user(),
            null,
            'poste',
            (string) $poste->id,
            null,
            $poste->only(['id', 'libelle', 'actif']),
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Poste mis à jour avec succès.',
            'poste'   => $poste,
        ]);
    }

    private function generateUniqueUniteCode(string $type, string $libelle): string
    {
        $prefix = match ($type) {
            'agence'  => 'AG',
            'service' => 'SRV',
            default   => 'DIR',
        };
        $slug = strtoupper(Str::slug($libelle, '_'));
        $base = substr("{$prefix}_{$slug}", 0, 26);
        $candidate = $base;
        $counter = 1;

        while (UniteOrganisation::query()->where('code', $candidate)->exists()) {
            $suffix = '_' . $counter++;
            $candidate = substr($base, 0, 30 - strlen($suffix)) . $suffix;
        }

        return $candidate;
    }

    private function validationMessages(): array
    {
        return [
            'code.required'       => 'Le code est obligatoire.',
            'code.unique'         => 'Ce code existe déjà.',
            'code.max'            => 'Le code ne doit pas dépasser la longueur maximale autorisée.',
            'libelle.required'    => 'Le libellé est obligatoire.',
            'libelle.unique'      => 'Ce libellé existe déjà.',
            'type.required'       => 'Le type d’unité est obligatoire.',
            'type.in'             => 'Le type d’unité sélectionné est invalide.',
            'parent_code.exists'  => 'L’unité de rattachement sélectionnée est introuvable.',
        ];
    }
}
