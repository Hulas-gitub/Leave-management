<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyCodeRequest;
use App\Mail\MailCodeRecuperation;
use App\Models\HistoriqueMotDePasse;
use App\Models\Poste;
use App\Models\SessionUtilisateur;
use App\Models\TentativeConnexion;
use App\Models\UniteOrganisation;
use App\Models\Utilisateur;
use App\Models\ZoneAffectation;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public const TOKEN_TTL_MINUTES = 60; // 1 heure
    public const MAX_LOGIN_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES = 15;
    public const OTP_TTL_MINUTES = 10;
    public const MAX_OTP_ATTEMPTS = 5;
    public const PASSWORD_HISTORY_LIMIT = 5;

    private const USER_RELATIONS = [
        'role',
        'roles.droits',
        'perimetres',
        'direction',
        'agence',
        'service',
        'zone',
        'poste',
        'agent.unite',
        'agent.zone',
        'agent.poste',
    ];

    public function __construct(
        protected AuditService $audit
    ) {}

    /**
     * Connexion sécurisée par email (@sgs-gabon.com uniquement) et mot de passe.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $password = $request->validated('password');

        if (! $this->isAllowedSgsEmail($email)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Accès refusé : seule une adresse @sgs-gabon.com est autorisée.',
            ], Response::HTTP_FORBIDDEN);
        }

        $user = Utilisateur::query()
            ->with(self::USER_RELATIONS)
            ->whereRaw('LOWER(email) = ?', [strtolower($email)])
            ->where('supprime', false)
            ->first();

        if (! $user) {
            TentativeConnexion::create([
                'identifiant' => substr($email, 0, 60),
                'adresse_ip'  => $request->ip(),
                'succes'      => false,
                'motif'       => 'compte_inconnu',
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Identifiants invalides.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Déverrouillage automatique si la période de verrouillage temporaire est écoulée
        if ($user->statut === 'verrouille' && $user->verrouille_jusqu_au && $user->verrouille_jusqu_au->isPast()) {
            $user->forceFill([
                'statut'              => 'actif',
                'echecs_consecutifs'  => 0,
                'verrouille_jusqu_au' => null,
            ])->save();
        }

        // Vérification du verrouillage / statut / expiration
        if ($user->verrouille_jusqu_au && $user->verrouille_jusqu_au->isFuture()) {
            TentativeConnexion::create([
                'identifiant'    => $user->identifiant,
                'utilisateur_id' => $user->id,
                'adresse_ip'     => $request->ip(),
                'succes'         => false,
                'motif'          => 'compte_verrouille',
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Compte temporairement verrouillé suite à plusieurs tentatives échouées. Réessayez plus tard.',
            ], Response::HTTP_LOCKED);
        }

        if ($user->statut !== 'actif' || ($user->date_expiration && $user->date_expiration->lt(today()))) {
            TentativeConnexion::create([
                'identifiant'    => $user->identifiant,
                'utilisateur_id' => $user->id,
                'adresse_ip'     => $request->ip(),
                'succes'         => false,
                'motif'          => 'compte_inactif_ou_expire',
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Ce compte est désactivé ou expiré. Contactez l’administrateur.',
            ], Response::HTTP_FORBIDDEN);
        }

        // Vérification du mot de passe hashé
        if (! Hash::check($password, (string) $user->mot_de_passe)) {
            $echecs = $user->echecs_consecutifs + 1;
            $locked = $echecs >= self::MAX_LOGIN_ATTEMPTS;

            $user->forceFill([
                'echecs_consecutifs'  => $echecs,
                'statut'              => $locked ? 'verrouille' : $user->statut,
                'verrouille_jusqu_au' => $locked ? now()->addMinutes(self::LOCKOUT_MINUTES) : $user->verrouille_jusqu_au,
            ])->save();

            TentativeConnexion::create([
                'identifiant'    => $user->identifiant,
                'utilisateur_id' => $user->id,
                'adresse_ip'     => $request->ip(),
                'succes'         => false,
                'motif'          => $locked ? 'verrouillage_5_echecs' : 'mot_de_passe_incorrect',
            ]);

            $this->audit->log(
                $locked ? 'compte_verrouille' : 'connexion_echouee',
                $user,
                null,
                'utilisateur',
                (string) $user->id,
                null,
                ['echecs_consecutifs' => $echecs],
                $request
            );

            return response()->json([
                'status'  => 'error',
                'message' => $locked
                    ? 'Compte verrouillé pendant 15 minutes après 5 tentatives échouées.'
                    : 'Identifiants invalides.',
            ], $locked ? Response::HTTP_LOCKED : Response::HTTP_UNAUTHORIZED);
        }

        // Connexion réussie
        $authPayload = $this->issueSessionAndToken($user, $request);

        TentativeConnexion::create([
            'identifiant'    => $user->identifiant,
            'utilisateur_id' => $user->id,
            'adresse_ip'     => $request->ip(),
            'succes'         => true,
            'motif'          => 'connexion_reussie',
        ]);

        $this->audit->log(
            'connexion_reussie',
            $user,
            null,
            'utilisateur',
            (string) $user->id,
            null,
            ['email' => $user->email],
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Connexion réussie.',
            ...$authPayload,
        ]);
    }

    /**
     * Profil détaillé de l'utilisateur authentifié.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $request->user()->load(self::USER_RELATIONS);

        return response()->json([
            'status' => 'success',
            ...$this->formatUserPayload($user),
        ]);
    }

    /**
     * Mise à jour des informations personnelles & d'affectation (réservée à l'Administrateur).
     */
    public function updateProfile(Request $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $request->user();

        if (! $user->roles()->where('roles.code', 'administrateur')->where('roles.actif', true)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Action refusée : seul l’administrateur peut modifier les informations de profil.',
            ], Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validate([
            'nom'            => ['required', 'string', 'min:2', 'max:150'],
            'email'          => ['required', 'email', 'max:150', 'unique:utilisateurs,email,' . $user->id],
            'matricule'      => ['nullable', 'string', 'max:20', 'unique:utilisateurs,matricule,' . $user->id],
            'direction_code' => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'agence_code'    => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'service_code'   => ['nullable', 'string', 'max:30', 'exists:unites_organisation,code'],
            'zone_code'      => ['nullable', 'string', 'max:20', 'exists:zones_affectation,code'],
            'poste_id'       => ['nullable', 'integer', 'exists:postes,id'],
            'poste_libelle'  => ['nullable', 'string', 'max:200'],
        ]);

        if (! $this->isAllowedSgsEmail($validated['email'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Seule une adresse professionnelle @sgs-gabon.com est autorisée.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $posteLibelle = $validated['poste_libelle'] ?? null;
        if (! empty($validated['poste_id']) && empty($posteLibelle)) {
            $posteLibelle = Poste::query()->whereKey($validated['poste_id'])->value('libelle');
        }

        $user->forceFill([
            'nom'            => trim($validated['nom']),
            'email'          => strtolower(trim($validated['email'])),
            'matricule'      => ! empty($validated['matricule']) ? trim($validated['matricule']) : null,
            'direction_code' => $validated['direction_code'] ?: null,
            'agence_code'    => $validated['agence_code'] ?: null,
            'service_code'   => $validated['service_code'] ?: null,
            'zone_code'      => $validated['zone_code'] ?: null,
            'poste_id'       => $validated['poste_id'] ?: null,
            'poste_libelle'  => $posteLibelle ? trim($posteLibelle) : null,
        ])->save();

        $this->audit->log(
            'mise_a_jour_profil_admin',
            $user,
            null,
            'utilisateur',
            (string) $user->id,
            null,
            ['email' => $user->email, 'matricule' => $user->matricule],
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Profil administrateur mis à jour avec succès.',
            ...$this->formatUserPayload($user->fresh(self::USER_RELATIONS)),
        ]);
    }

    /**
     * Référentiels d'organisation (directions, agences, services, zones, postes) pour l'Administrateur.
     */
    public function organisationOptions(): JsonResponse
    {
        $unites = UniteOrganisation::query()
            ->where('actif', true)
            ->where('supprime', false)
            ->orderBy('ordre_affichage')
            ->orderBy('libelle')
            ->get(['code', 'parent_code', 'type', 'libelle']);

        return response()->json([
            'status'     => 'success',
            'directions' => $unites->where('type', 'direction')->values(),
            'agences'    => $unites->where('type', 'agence')->values(),
            'services'   => $unites->where('type', 'service')->values(),
            'zones'      => ZoneAffectation::query()
                ->where('actif', true)
                ->orderBy('ordre_affichage')
                ->orderBy('libelle')
                ->get(['code', 'libelle']),
            'postes'     => Poste::query()
                ->where('actif', true)
                ->orderBy('libelle')
                ->get(['id', 'libelle']),
        ]);
    }

    /**
     * Déconnexion du token / session en cours.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $request->user();
        $token = $user->currentAccessToken();

        if ($token) {
            SessionUtilisateur::query()
                ->where('session_id', 'sanctum_' . $token->id)
                ->whereNull('revoquee_le')
                ->update([
                    'revoquee_le'  => now(),
                    'revoquee_par' => $user->id,
                ]);

            $token->delete();
        }

        $this->audit->log(
            'deconnexion',
            $user,
            null,
            'utilisateur',
            (string) $user->id,
            null,
            null,
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Déconnexion effectuée avec succès.',
        ]);
    }

    /**
     * Déconnexion globale : révoque tous les jetons et sessions actives de l'utilisateur.
     */
    public function logoutAll(Request $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $request->user();

        SessionUtilisateur::query()
            ->where('utilisateur_id', $user->id)
            ->whereNull('revoquee_le')
            ->update([
                'revoquee_le'  => now(),
                'revoquee_par' => $user->id,
            ]);

        $user->tokens()->delete();

        $this->audit->log(
            'deconnexion_globale',
            $user,
            null,
            'utilisateur',
            (string) $user->id,
            null,
            null,
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Toutes vos sessions ont été déconnectées.',
        ]);
    }

    /**
     * Changement de mot de passe pour un utilisateur connecté (avec contrôle d'historique).
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        /** @var Utilisateur $user */
        $user = $request->user();

        if (! Hash::check($request->validated('current_password'), (string) $user->mot_de_passe)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Le mot de passe actuel est incorrect.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $newPassword = $request->validated('password');

        if ($this->isPasswordReused($user, $newPassword)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Pour des raisons de sécurité, vous ne pouvez pas réutiliser l’un de vos 5 derniers mots de passe.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $hashed = Hash::make($newPassword);

        DB::transaction(function () use ($user, $hashed) {
            $user->forceFill([
                'mot_de_passe'               => $hashed,
                'changement_mdp_obligatoire' => false,
                'mot_de_passe_expire_le'     => now()->addMonths(6),
            ])->save();

            HistoriqueMotDePasse::create([
                'utilisateur_id' => $user->id,
                'empreinte'      => $hashed,
                'date'           => now(),
            ]);

            // Déconnexion automatique : révoque tous les jetons et sessions actives
            SessionUtilisateur::query()
                ->where('utilisateur_id', $user->id)
                ->whereNull('revoquee_le')
                ->update([
                    'revoquee_le'  => now(),
                    'revoquee_par' => $user->id,
                ]);
            $user->tokens()->delete();
        });

        $this->audit->log(
            'changement_mot_de_passe',
            $user,
            null,
            'utilisateur',
            (string) $user->id,
            null,
            null,
            $request
        );

        return response()->json([
            'status'          => 'success',
            'force_relogin'   => true,
            'message'         => 'Mot de passe mis à jour avec succès (validité 6 mois). Vous allez être déconnecté pour vous reconnecter.',
        ]);
    }

    /**
     * Étape 1 (Mot de passe oublié 2FA) : Envoi d'un code à 8 chiffres sur l'email @sgs-gabon.com.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->validated('email');

        $user = Utilisateur::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($email)])
            ->where('supprime', false)
            ->first();

        if (! $user || $user->statut === 'desactive' || $user->statut === 'expire') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aucun compte actif trouvé avec cette adresse @sgs-gabon.com.',
            ], Response::HTTP_NOT_FOUND);
        }

        $code = (string) random_int(10000000, 99999999);
        $now = now();

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => strtolower($user->email)],
            [
                'token'            => Hash::make($code),
                'reset_token_hash' => null,
                'attempts'         => 0,
                'verified_at'      => null,
                'expires_at'       => $now->copy()->addMinutes(self::OTP_TTL_MINUTES),
                'created_at'       => $now,
            ]
        );

        try {
            Mail::to($user->email)->send(new MailCodeRecuperation(
                nom: $user->nom,
                email: $user->email,
                code: $code,
                minutesValidite: self::OTP_TTL_MINUTES,
                adresseIp: $request->ip(),
            ));
        } catch (\Throwable $e) {
            DB::table('password_reset_tokens')->where('email', strtolower($user->email))->delete();
            Log::error('Échec d’envoi du code 2FA par email', [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'L’envoi de l’email a échoué. Vérifiez la connexion au serveur SMTP.',
            ], Response::HTTP_BAD_GATEWAY);
        }

        $this->audit->log(
            'demande_code_2fa_mdp_oublie',
            $user,
            null,
            'utilisateur',
            (string) $user->id,
            null,
            ['email' => $user->email],
            $request
        );

        $payload = [
            'status'          => 'success',
            'message'         => 'Un code de sécurité à 8 chiffres a été envoyé à votre adresse @sgs-gabon.com.',
            'expires_minutes' => self::OTP_TTL_MINUTES,
        ];

        if (config('mail.default') === 'log' && app()->environment('local') && config('app.debug')) {
            $payload['debug_code'] = $code;
        }

        return response()->json($payload);
    }

    /**
     * Étape 2 (Mot de passe oublié 2FA) : Vérification du code à 8 chiffres.
     */
    public function verifyCode(VerifyCodeRequest $request): JsonResponse
    {
        $email = strtolower($request->validated('email'));
        $code = $request->validated('code');

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aucune demande de réinitialisation en cours pour cette adresse.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($record->expires_at && now()->greaterThan($record->expires_at)) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return response()->json([
                'status'  => 'error',
                'message' => 'Ce code à 8 chiffres a expiré. Veuillez en demander un nouveau.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($record->attempts >= self::MAX_OTP_ATTEMPTS) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return response()->json([
                'status'  => 'error',
                'message' => 'Nombre maximal de tentatives dépassé. Demandez un nouveau code.',
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        if (! Hash::check($code, $record->token)) {
            $attempts = $record->attempts + 1;

            if ($attempts >= self::MAX_OTP_ATTEMPTS) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
            } else {
                DB::table('password_reset_tokens')->where('email', $email)->update([
                    'attempts' => $attempts,
                ]);
            }

            return response()->json([
                'status'  => 'error',
                'message' => 'Code à 8 chiffres incorrect.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $resetToken = Str::random(64);

        DB::table('password_reset_tokens')->where('email', $email)->update([
            'reset_token_hash' => Hash::make($resetToken),
            'verified_at'      => now(),
        ]);

        $user = Utilisateur::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($user) {
            $this->audit->log(
                'code_2fa_mdp_oublie_verifie',
                $user,
                null,
                'utilisateur',
                (string) $user->id,
                null,
                null,
                $request
            );
        }

        return response()->json([
            'status'      => 'success',
            'message'     => 'Code à 8 chiffres vérifié. Vous pouvez définir votre nouveau mot de passe.',
            'reset_token' => $resetToken,
        ]);
    }

    /**
     * Étape 3 (NouveauMotDePasse) : Enregistre le nouveau mot de passe et connecte l'utilisateur.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $email = strtolower($request->validated('email'));
        $resetToken = $request->validated('reset_token');
        $newPassword = $request->validated('password');

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (
            ! $record
            || ! $record->verified_at
            || ! $record->reset_token_hash
            || ($record->expires_at && now()->greaterThan($record->expires_at))
            || ! Hash::check($resetToken, $record->reset_token_hash)
        ) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Session de réinitialisation expirée ou invalide. Veuillez recommencer.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = Utilisateur::query()
            ->with(['roles.droits', 'perimetres', 'agent'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('supprime', false)
            ->first();

        if (! $user || ! $this->isAllowedSgsEmail((string) $user->email)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Compte introuvable ou non autorisé.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($this->isPasswordReused($user, $newPassword)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Vous ne pouvez pas réutiliser l’un de vos 5 derniers mots de passe.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $hashed = Hash::make($newPassword);

        DB::transaction(function () use ($user, $hashed, $email) {
            $user->forceFill([
                'mot_de_passe'               => $hashed,
                'changement_mdp_obligatoire' => false,
                'echecs_consecutifs'         => 0,
                'verrouille_jusqu_au'        => null,
                'statut'                     => $user->statut === 'verrouille' ? 'actif' : $user->statut,
            ])->save();

            HistoriqueMotDePasse::create([
                'utilisateur_id' => $user->id,
                'empreinte'      => $hashed,
                'date'           => now(),
            ]);

            DB::table('password_reset_tokens')->where('email', $email)->delete();

            // Révoque les anciens tokens/sessions par sécurité
            SessionUtilisateur::query()
                ->where('utilisateur_id', $user->id)
                ->whereNull('revoquee_le')
                ->update([
                    'revoquee_le'  => now(),
                    'revoquee_par' => $user->id,
                ]);
            $user->tokens()->delete();
        });

        $authPayload = $this->issueSessionAndToken($user->fresh(self::USER_RELATIONS), $request);

        $this->audit->log(
            'reinitialisation_mot_de_passe',
            $user,
            null,
            'utilisateur',
            (string) $user->id,
            null,
            ['email' => $user->email],
            $request
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Mot de passe réinitialisé avec succès. Redirection vers votre espace...',
            ...$authPayload,
        ]);
    }

    /**
     * Crée le token Sanctum (validité 1h) + la session applicative dans `sessions_utilisateur`.
     * Révoque automatiquement les anciennes sessions du même utilisateur pour éviter les doublons.
     */
    protected function issueSessionAndToken(Utilisateur $user, Request $request): array
    {
        $expiresAt = now()->addMinutes(self::TOKEN_TTL_MINUTES);

        // Révoquer toutes les anciennes sessions actives de cet utilisateur
        SessionUtilisateur::query()
            ->where('utilisateur_id', $user->id)
            ->whereNull('revoquee_le')
            ->update([
                'revoquee_le'  => now(),
                'revoquee_par' => $user->id, // Révoqué par l'utilisateur lui-même lors de la nouvelle connexion
            ]);

        // Supprimer les anciens tokens Sanctum
        $user->tokens()->delete();

        $newToken = $user->createToken('leave-spa', ['*'], $expiresAt);

        $user->forceFill([
            'echecs_consecutifs'  => 0,
            'verrouille_jusqu_au' => null,
            'dernier_acces'       => now(),
        ])->save();

        SessionUtilisateur::create([
            'session_id'        => 'sanctum_' . $newToken->accessToken->id,
            'utilisateur_id'    => $user->id,
            'adresse_ip'        => $request->ip(),
            'navigateur'        => substr((string) ($request->userAgent() ?? 'Inconnu'), 0, 255),
            'debut'             => now(),
            'derniere_activite' => now(),
            'expire_le'         => $expiresAt,
        ]);

        return [
            'token'              => $newToken->plainTextToken,
            'token_type'         => 'Bearer',
            'expires_at'         => $expiresAt->toIso8601String(),
            'expires_in_minutes' => self::TOKEN_TTL_MINUTES,
            ...$this->formatUserPayload($user),
        ];
    }

    /**
     * Formate les informations de l'utilisateur + ses rôles et permissions pour le frontend React.
     */
    protected function formatUserPayload(Utilisateur $user): array
    {
        $roles = $user->roles
            ->where('actif', true)
            ->map(fn ($role) => [
                'code'    => $role->code,
                'libelle' => $role->libelle,
            ])
            ->values();

        $permissions = $user->roles
            ->where('actif', true)
            ->flatMap(fn ($role) => $role->droits->pluck('code'))
            ->unique()
            ->values();

        $agent = $user->agent;
        $agentUnite = $agent?->unite;

        $directionCode = $user->direction_code
            ?? ($agentUnite?->type === 'direction' ? $agentUnite->code : null);
        $directionLibelle = $user->direction?->libelle
            ?? ($agentUnite?->type === 'direction' ? $agentUnite->libelle : null);

        $agenceCode = $user->agence_code
            ?? ($agentUnite?->type === 'agence' ? $agentUnite->code : null);
        $agenceLibelle = $user->agence?->libelle
            ?? ($agentUnite?->type === 'agence' ? $agentUnite->libelle : null);

        $serviceCode = $user->service_code
            ?? ($agentUnite?->type === 'service' ? $agentUnite->code : null);
        $serviceLibelle = $user->service?->libelle
            ?? ($agentUnite?->type === 'service' ? $agentUnite->libelle : null);

        $zoneCode = $user->zone_code ?? $agent?->zone_code;
        $zoneLibelle = $user->zone?->libelle ?? $agent?->zone?->libelle;

        $posteId = $user->poste_id ?? $agent?->poste_id;
        $posteLibelle = $user->poste?->libelle
            ?? $user->poste_libelle
            ?? $agent?->poste?->libelle
            ?? $agent?->poste_libelle;

        return [
            'user' => [
                'id'                         => $user->id,
                'identifiant'                => $user->identifiant,
                'nom'                        => $user->nom,
                'email'                      => $user->email,
                'matricule'                  => $user->matricule,
                'role_code'                  => $user->role_code ?? ($roles->first()['code'] ?? null),
                'direction_code'             => $directionCode,
                'direction_libelle'          => $directionLibelle,
                'agence_code'                => $agenceCode,
                'agence_libelle'             => $agenceLibelle,
                'service_code'               => $serviceCode,
                'service_libelle'            => $serviceLibelle,
                'zone_code'                  => $zoneCode,
                'zone_libelle'               => $zoneLibelle,
                'poste_id'                   => $posteId,
                'poste_libelle'              => $posteLibelle,
                'statut'                     => $user->statut,
                'double_authentification'    => $user->double_authentification_active,
                'must_change_password'       => $user->changement_mdp_obligatoire,
                'mot_de_passe_expire_le'     => $user->mot_de_passe_expire_le?->toIso8601String(),
                'dernier_acces'              => $user->dernier_acces?->toIso8601String(),
                'roles'                      => $roles,
                'primary_role'               => $user->role_code ?? ($roles->first()['code'] ?? null),
                'permissions'                => $permissions,
                'perimetres'                 => $user->perimetres,
            ],
        ];
    }

    protected function isAllowedSgsEmail(string $email): bool
    {
        return (bool) preg_match('/^[^@\s]+@sgs-gabon\.com$/i', trim($email));
    }

    protected function isPasswordReused(Utilisateur $user, string $plainPassword): bool
    {
        $recentHashes = HistoriqueMotDePasse::query()
            ->where('utilisateur_id', $user->id)
            ->orderByDesc('date')
            ->limit(self::PASSWORD_HISTORY_LIMIT)
            ->pluck('empreinte');

        foreach ($recentHashes as $hash) {
            if (Hash::check($plainPassword, (string) $hash)) {
                return true;
            }
        }

        return false;
    }
}
