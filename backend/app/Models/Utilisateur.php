<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Utilisateur extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'utilisateurs';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'identifiant',
        'nom',
        'email',
        'matricule',
        'role_code',
        'direction_code',
        'agence_code',
        'service_code',
        'zone_code',
        'poste_id',
        'poste_libelle',
        'mot_de_passe',
        'double_authentification_active',
        'secret_double_authentification_chiffre',
        'statut',
        'echecs_consecutifs',
        'verrouille_jusqu_au',
        'changement_mdp_obligatoire',
        'mot_de_passe_expire_le',
        'date_expiration',
        'cumul_autorise_par',
        'dernier_acces',
        'supprime',
    ];

    protected $hidden = [
        'mot_de_passe',
        'secret_double_authentification_chiffre',
    ];

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'double_authentification_active' => 'boolean',
            'changement_mdp_obligatoire' => 'boolean',
            'mot_de_passe_expire_le' => 'datetime',
            'supprime' => 'boolean',
            'echecs_consecutifs' => 'integer',
            'verrouille_jusqu_au' => 'datetime',
            'date_expiration' => 'date',
            'dernier_acces' => 'datetime',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->mot_de_passe;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_code', 'code');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'direction_code', 'code');
    }

    public function agence(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'agence_code', 'code');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'service_code', 'code');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ZoneAffectation::class, 'zone_code', 'code');
    }

    public function poste(): BelongsTo
    {
        return $this->belongsTo(Poste::class, 'poste_id');
    }

    public function cumulAutorisePar(): BelongsTo
    {
        return $this->belongsTo(self::class, 'cumul_autorise_par');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_utilisateur', 'utilisateur_id', 'role_code', 'id', 'code')
            ->withPivot(['attribue_par', 'attribue_le']);
    }

    public function perimetres(): HasMany
    {
        return $this->hasMany(PerimetreUtilisateur::class, 'utilisateur_id');
    }

    public function historiqueMotsDePasse(): HasMany
    {
        return $this->hasMany(HistoriqueMotDePasse::class, 'utilisateur_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(SessionUtilisateur::class, 'utilisateur_id');
    }

    public function tentativesConnexion(): HasMany
    {
        return $this->hasMany(TentativeConnexion::class, 'utilisateur_id');
    }

    public function codesSecours2fa(): HasMany
    {
        return $this->hasMany(CodeSecours2fa::class, 'utilisateur_id');
    }

    public function accesAuditeur(): HasMany
    {
        return $this->hasMany(AccesAuditeur::class, 'utilisateur_id');
    }

    public function notificationsRecues(): HasMany
    {
        return $this->hasMany(NotificationMetier::class, 'destinataire_id');
    }

    public function hasRole(string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : func_get_args();
        $userRoleCodes = $this->roles->pluck('code')->map(fn ($c) => self::canonicalizeRole((string) $c))->all();

        foreach ($roleList as $expected) {
            if (in_array(self::canonicalizeRole((string) $expected), $userRoleCodes, true)) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(string $droitCode): bool
    {
        return $this->roles()->whereHas('droits', fn ($q) => $q->where('droits.code', $droitCode))->exists();
    }

    public static function canonicalizeRole(string $role): string
    {
        $normalized = strtolower(trim($role));
        $normalized = str_replace([' ', '_', '-', 'é', 'è'], ['', '', '', 'e', 'e'], $normalized);

        return match ($normalized) {
            'admin', 'administrateur' => 'administrateur',
            'drh' => 'drh',
            'chefdeservice', 'chefservice', 'chef' => 'chef_service',
            'gestionnaireconge', 'gestionnairedesconges', 'gestionnaire' => 'gestionnaire',
            'paie' => 'paie',
            'auditeur', 'audit' => 'auditeur',
            'directiongenerale', 'direction', 'dg' => 'direction',
            default => $normalized,
        };
    }

    public function isAdmin(): bool { return $this->hasRole('administrateur'); }
    public function isDRH(): bool { return $this->hasRole('drh'); }
    public function isChefDeService(): bool { return $this->hasRole('chef_service'); }
    public function isGestionnaire(): bool { return $this->hasRole('gestionnaire'); }
    public function isPaie(): bool { return $this->hasRole('paie'); }
    public function isAuditeur(): bool { return $this->hasRole('auditeur'); }
    public function isDG(): bool { return $this->hasRole('direction'); }
}
