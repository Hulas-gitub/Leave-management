<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\MailMotDePasseGenere;
use App\Models\Agent;
use App\Models\HistoriqueMotDePasse;
use App\Models\Role;
use App\Models\SessionUtilisateur;
use App\Models\UniteOrganisation;
use App\Models\Utilisateur;
use App\Models\ZoneAffectation;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

class UtilisateurController extends Controller
{
    public function __construct(
        protected AuditService $audit
    ) {}

    /**
     * Liste des utilisateurs + référentiels (rôles, directions, agences, services, zones).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(5, (int) $request->integer('per_page', 10)));
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $statusFilter = trim((string) $request->query('statut', ''));

        $query = Utilisateur::query()
            ->with(['role', 'roles', 'direction', 'agence', 'service', 'zone'])
            ->where('supprime', false)
            ->orderByDesc('cree_le');

        if ($roleFilter !== '' && $roleFilter !== 'Tous') {
            $query->where(function ($q) use ($roleFilter) {
                $q->where('role_code', $roleFilter)
                    ->orWhereHas('roles', fn ($rq) => $rq->where('roles.code', $roleFilter));
            });
        }

        if ($statusFilter !== '' && $statusFilter !== 'Tous') {
            $query->where('statut', $statusFilter);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('nom', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('identifiant', 'like', $like)
                    ->orWhere('matricule', 'like', $like);
            });
        }

        $paginated = $query->paginate($perPage);
        $users = collect($paginated->items())->map(fn (Utilisateur $u) => $this->formatUser($u))->values();

        $unites = UniteOrganisation::query()
            ->where('actif', true)
            ->where('supprime', false)
            ->orderBy('ordre_affichage')
            ->orderBy('libelle')
            ->get(['code', 'parent_code', 'type', 'libelle']);

        return response()->json([
            'status'  => 'success',
            'items'   => $users,
            'meta'    => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
            ],
            'options' => [
                'roles'      => Role::query()->where('actif', true)->orderBy('libelle')->get(['code', 'libelle']),
                'directions' => $unites->where('type', 'direction')->values(),
                'agences'    => $unites->where('type', 'agence')->values(),
                'services'   => $unites->where('type', 'service')->values(),
                'zones'      => ZoneAffectation::query()->where('actif', true)->orderBy('ordre_affichage')->orderBy('libelle')->get(['code', 'libelle']),
            ],
        ]);
    }

    /**
     * Crée un compte utilisateur (et sa fiche agent minimale si un matricule est fourni).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom'            => ['required', 'string', 'min:2', 'max:150'],
            'email'          => ['required', 'email', 'max:150', 'unique:utilisateurs,email'],
            'matricule'      => ['nullable', 'string', 'max:20', 'unique:utilisateurs,matricule'],
            'role_code'      => ['required', 'string', 'exists:roles,code'],
            'roles'          => ['nullable', 'array'],
            'roles.*'        => ['string', 'exists:roles,code'],
            'direction_code' => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'agence_code'    => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'service_code'   => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'zone_code'      => ['nullable', 'string', 'max:20', 'exists:zones_affectation,code'],
            'poste_libelle'  => ['nullable', 'string', 'max:200'],
            'password'       => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], $this->validationMessages());

        $email = strtolower(trim($validated['email']));
        if (! $this->isAllowedSgsEmail($email)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Seule une adresse professionnelle @sgs-gabon.com est autorisée.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $identifiant = $this->generateUniqueIdentifiant($email);
        $matricule = ! empty(trim((string) ($validated['matricule'] ?? '')))
            ? trim($validated['matricule'])
            : null;

        $roleCodes = collect($validated['roles'] ?? [])
            ->push($validated['role_code'])
            ->unique()
            ->values();

        $user = DB::transaction(function () use ($validated, $email, $identifiant, $matricule, $roleCodes, $request) {
            if ($matricule) {
                $this->ensureAgentExists($matricule, $validated, $email);
            }

            $hashed = Hash::make($validated['password']);
            $user = Utilisateur::create([
                'identifiant'                => $identifiant,
                'nom'                        => trim($validated['nom']),
                'email'                      => $email,
                'matricule'                  => $matricule,
                'role_code'                  => $validated['role_code'],
                'direction_code'             => $validated['direction_code'] ?: null,
                'agence_code'                => $validated['agence_code'] ?: null,
                'service_code'               => $validated['service_code'] ?: null,
                'zone_code'                  => $validated['zone_code'] ?: null,
                'poste_libelle'              => ! empty($validated['poste_libelle']) ? trim($validated['poste_libelle']) : null,
                'mot_de_passe'               => $hashed,
                'double_authentification_active' => false,
                'statut'                     => 'actif',
                'echecs_consecutifs'         => 0,
                'changement_mdp_obligatoire' => true,
                'mot_de_passe_expire_le'     => now()->addMonths(6),
                'supprime'                   => false,
            ]);

            HistoriqueMotDePasse::create([
                'utilisateur_id' => $user->id,
                'empreinte'      => $hashed,
                'date'           => now(),
            ]);

            $pivotData = $roleCodes->mapWithKeys(fn ($code) => [
                $code => [
                    'attribue_par' => $request->user()->id,
                    'attribue_le'  => now(),
                ],
            ])->all();
            $user->roles()->sync($pivotData);

            return $user;
        });

        $fresh = $user->fresh(['role', 'roles', 'direction', 'agence', 'service', 'zone']);

        // Envoi de l'email avec le mot de passe généré
        try {
            Mail::to($fresh->email)->send(new MailMotDePasseGenere(
                nom: $fresh->nom,
                email: $fresh->email,
                identifiant: $fresh->identifiant,
                motDePasse: $validated['password'],
                roleLibelle: $fresh->role?->libelle,
            ));
        } catch (\Throwable $e) {
            // On ne bloque pas la création si l'envoi échoue, mais on log l'erreur
            logger()->error('Erreur envoi email mot de passe généré', [
                'user_id' => $fresh->id,
                'email' => $fresh->email,
                'error' => $e->getMessage(),
            ]);
        }

        $this->audit->log(
            'creation_utilisateur',
            $request->user(),
            null,
            'utilisateur',
            (string) $fresh->id,
            null,
            $fresh->only(['nom', 'email', 'matricule', 'role_code', 'direction_code', 'agence_code', 'service_code', 'zone_code', 'poste_libelle']),
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Compte {$fresh->nom} créé avec succès. Un email avec ses identifiants de connexion lui a été envoyé.",
            'item'    => $this->formatUser($fresh),
        ], Response::HTTP_CREATED);
    }

    /**
     * Met à jour un utilisateur, son rôle et son affectation.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = Utilisateur::query()->where('supprime', false)->findOrFail($id);

        $validated = $request->validate([
            'nom'            => ['required', 'string', 'min:2', 'max:150'],
            'email'          => ['required', 'email', 'max:150', 'unique:utilisateurs,email,' . $user->id],
            'matricule'      => ['nullable', 'string', 'max:20', 'unique:utilisateurs,matricule,' . $user->id],
            'role_code'      => ['required', 'string', 'exists:roles,code'],
            'roles'          => ['nullable', 'array'],
            'roles.*'        => ['string', 'exists:roles,code'],
            'direction_code' => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'agence_code'    => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'service_code'   => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'zone_code'      => ['nullable', 'string', 'max:20', 'exists:zones_affectation,code'],
            'poste_libelle'  => ['nullable', 'string', 'max:200'],
            'password'       => ['nullable', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], $this->validationMessages());

        $email = strtolower(trim($validated['email']));
        if (! $this->isAllowedSgsEmail($email)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Seule une adresse professionnelle @sgs-gabon.com est autorisée.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $avant = $user->only([
            'nom', 'email', 'matricule', 'role_code',
            'direction_code', 'agence_code', 'service_code', 'zone_code', 'poste_libelle',
        ]);

        $matricule = ! empty(trim((string) ($validated['matricule'] ?? '')))
            ? trim($validated['matricule'])
            : null;

        $roleCodes = collect($validated['roles'] ?? [])
            ->push($validated['role_code'])
            ->unique()
            ->values();

        DB::transaction(function () use ($user, $validated, $email, $matricule, $roleCodes, $request) {
            if ($matricule) {
                $this->ensureAgentExists($matricule, $validated, $email);
            }

            $attrs = [
                'nom'            => trim($validated['nom']),
                'email'          => $email,
                'matricule'      => $matricule,
                'role_code'      => $validated['role_code'],
                'direction_code' => $validated['direction_code'] ?: null,
                'agence_code'    => $validated['agence_code'] ?: null,
                'service_code'   => $validated['service_code'] ?: null,
                'zone_code'      => $validated['zone_code'] ?: null,
                'poste_libelle'  => ! empty($validated['poste_libelle']) ? trim($validated['poste_libelle']) : null,
            ];

            if (! empty($validated['password'])) {
                $hashed = Hash::make($validated['password']);
                $attrs['mot_de_passe'] = $hashed;
                $attrs['mot_de_passe_expire_le'] = now()->addMonths(6);
                HistoriqueMotDePasse::create([
                    'utilisateur_id' => $user->id,
                    'empreinte'      => $hashed,
                    'date'           => now(),
                ]);
            }

            $user->forceFill($attrs)->save();

            $pivotData = $roleCodes->mapWithKeys(fn ($code) => [
                $code => [
                    'attribue_par' => $request->user()->id,
                    'attribue_le'  => now(),
                ],
            ])->all();
            $user->roles()->sync($pivotData);
        });

        $fresh = $user->fresh(['role', 'roles', 'direction', 'agence', 'service', 'zone']);
        $apres = $fresh->only([
            'nom', 'email', 'matricule', 'role_code',
            'direction_code', 'agence_code', 'service_code', 'zone_code', 'poste_libelle',
        ]);

        $this->audit->log(
            'modification_utilisateur',
            $request->user(),
            null,
            'utilisateur',
            (string) $fresh->id,
            $avant,
            $apres,
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Compte {$fresh->nom} mis à jour avec succès.",
            'item'    => $this->formatUser($fresh),
        ]);
    }

    /**
     * Active, déverrouille ou désactive un compte utilisateur.
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $user = Utilisateur::query()->where('supprime', false)->findOrFail($id);

        if ($user->id === $request->user()->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Vous ne pouvez pas désactiver votre propre compte connecté.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $avant = ['statut' => $user->statut];
        $newStatus = $user->statut === 'actif' ? 'desactive' : 'actif';

        DB::transaction(function () use ($user, $newStatus, $request) {
            $user->forceFill([
                'statut'              => $newStatus,
                'echecs_consecutifs'  => 0,
                'verrouille_jusqu_au' => null,
            ])->save();

            if ($newStatus !== 'actif') {
                SessionUtilisateur::query()
                    ->where('utilisateur_id', $user->id)
                    ->whereNull('revoquee_le')
                    ->update([
                        'revoquee_le'  => now(),
                        'revoquee_par' => $request->user()->id,
                    ]);
                $user->tokens()->delete();
            }
        });

        $this->audit->log(
            'modification_statut_utilisateur',
            $request->user(),
            null,
            'utilisateur',
            (string) $user->id,
            $avant,
            ['statut' => $newStatus],
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => $newStatus === 'actif'
                ? "Compte {$user->nom} activé avec succès."
                : "Compte {$user->nom} désactivé avec succès.",
            'item'    => $this->formatUser($user->fresh(['role', 'roles', 'direction', 'agence', 'service', 'zone'])),
        ]);
    }

    /**
     * Supprime logiquement un compte utilisateur.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = Utilisateur::query()->where('supprime', false)->findOrFail($id);

        if ($user->id === $request->user()->id) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Vous ne pouvez pas supprimer votre propre compte connecté.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        DB::transaction(function () use ($user, $request) {
            $user->forceFill([
                'statut'   => 'desactive',
                'supprime' => true,
            ])->save();

            SessionUtilisateur::query()
                ->where('utilisateur_id', $user->id)
                ->whereNull('revoquee_le')
                ->update([
                    'revoquee_le'  => now(),
                    'revoquee_par' => $request->user()->id,
                ]);
            $user->tokens()->delete();
        });

        $this->audit->log(
            'suppression_utilisateur',
            $request->user(),
            null,
            'utilisateur',
            (string) $user->id,
            ['email' => $user->email, 'statut' => 'actif'],
            ['statut' => 'supprime'],
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Compte {$user->nom} supprimé avec succès.",
        ]);
    }

    protected function formatUser(Utilisateur $user): array
    {
        $roles = $user->roles->map(fn ($r) => [
            'code'    => $r->code,
            'libelle' => $r->libelle,
        ])->values();

        return [
            'id'                => $user->id,
            'identifiant'       => $user->identifiant,
            'nom'               => $user->nom,
            'email'             => $user->email,
            'matricule'         => $user->matricule,
            'role_code'         => $user->role_code ?? ($roles->first()['code'] ?? null),
            'role_libelle'      => $user->role?->libelle ?? ($roles->first()['libelle'] ?? '—'),
            'roles'             => $roles,
            'direction_code'    => $user->direction_code,
            'direction_libelle' => $user->direction?->libelle,
            'agence_code'       => $user->agence_code,
            'agence_libelle'    => $user->agence?->libelle,
            'service_code'      => $user->service_code,
            'service_libelle'   => $user->service?->libelle,
            'zone_code'         => $user->zone_code,
            'zone_libelle'      => $user->zone?->libelle,
            'poste_libelle'     => $user->poste_libelle,
            'statut'            => $user->statut,
            'dernier_acces'     => $user->dernier_acces?->toIso8601String(),
        ];
    }

    protected function ensureAgentExists(string $matricule, array $validated, string $email): void
    {
        $uniteCode = $validated['service_code']
            ?: ($validated['agence_code']
            ?: ($validated['direction_code']
            ?: UniteOrganisation::query()->where('supprime', false)->value('code')));

        if (! $uniteCode) {
            return;
        }

        $parts = preg_split('/\s+/', trim($validated['nom']), 2);
        $prenoms = count($parts) > 1 ? $parts[0] : '';
        $nom = count($parts) > 1 ? $parts[1] : $parts[0];

        Agent::query()->firstOrCreate(
            ['matricule' => $matricule],
            [
                'nom'               => $nom,
                'prenoms'           => $prenoms,
                'unite_code'        => $uniteCode,
                'zone_code'         => $validated['zone_code'] ?: null,
                'poste_libelle'     => ! empty($validated['poste_libelle']) ? trim($validated['poste_libelle']) : null,
                'statut'            => 'actif',
                'dossier_incomplet' => true,
                'email'             => $email,
                'supprime'          => false,
            ]
        );
    }

    protected function isAllowedSgsEmail(string $email): bool
    {
        return (bool) preg_match('/^[^@\s]+@sgs-gabon\.com$/i', trim($email));
    }

    protected function generateUniqueIdentifiant(string $email): string
    {
        $base = substr(explode('@', $email)[0], 0, 52);
        $candidate = $base;
        $counter = 1;

        while (Utilisateur::query()->where('identifiant', $candidate)->exists()) {
            $candidate = substr($base, 0, 52) . '_' . $counter++;
        }

        return $candidate;
    }

    protected function validationMessages(): array
    {
        return [
            'nom.required'        => 'Le nom complet est obligatoire.',
            'nom.min'             => 'Le nom complet doit contenir au moins 2 caractères.',
            'email.required'      => 'L’adresse e-mail est obligatoire.',
            'email.email'         => 'L’adresse e-mail n’est pas valide.',
            'email.unique'        => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
            'matricule.unique'    => 'Ce matricule est déjà attribué à un autre utilisateur.',
            'matricule.max'       => 'Le matricule ne doit pas dépasser 20 caractères.',
            'role_code.required'  => 'Veuillez sélectionner un rôle.',
            'role_code.exists'    => 'Le rôle sélectionné est invalide.',
            'direction_code.exists' => 'La direction sélectionnée est invalide.',
            'agence_code.exists'    => 'L’agence sélectionnée est invalide.',
            'service_code.exists'   => 'Le service sélectionné est invalide.',
            'zone_code.exists'      => 'La zone sélectionnée est invalide.',
            'password.required'   => 'Le mot de passe est obligatoire.',
            'password.min'        => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.mixed'      => 'Le mot de passe doit contenir au moins une majuscule et une minuscule.',
            'password.numbers'    => 'Le mot de passe doit contenir au moins un chiffre.',
            'password.symbols'    => 'Le mot de passe doit contenir au moins un caractère spécial (+, *, @, _, ...).',
        ];
    }
}
