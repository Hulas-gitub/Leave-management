<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Agent extends Model
{
    protected $table = 'agents';
    protected $primaryKey = 'matricule';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'matricule',
        'civilite',
        'nom',
        'prenoms',
        'date_naissance',
        'sexe',
        'date_embauche',
        'date_anciennete_reconnue',
        'poste_id',
        'poste_libelle',
        'unite_code',
        'zone_code',
        'categorie_id',
        'statut',
        'dossier_incomplet',
        'champs_manquants',
        'type_contrat_code',
        'date_fin_contrat',
        'date_retraite_prevue',
        'jamais_pris_conge',
        'date_derniere_reprise_ouverture',
        'jours_restants_ouverture',
        'date_sortie',
        'motif_sortie',
        'telephone',
        'email',
        'matricule_paie',
        'supprime',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'date_embauche' => 'date',
            'date_anciennete_reconnue' => 'date',
            'date_ouverture_droit' => 'date',
            'date_fin_contrat' => 'date',
            'date_retraite_prevue' => 'date',
            'date_derniere_reprise_ouverture' => 'date',
            'date_sortie' => 'date',
            'dossier_incomplet' => 'boolean',
            'champs_manquants' => 'array',
            'jamais_pris_conge' => 'boolean',
            'jours_restants_ouverture' => 'decimal:2',
            'supprime' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'unite_code', 'code');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ZoneAffectation::class, 'zone_code', 'code');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategoriePersonnel::class, 'categorie_id');
    }

    public function poste(): BelongsTo
    {
        return $this->belongsTo(Poste::class, 'poste_id');
    }

    public function typeContrat(): BelongsTo
    {
        return $this->belongsTo(TypeContrat::class, 'type_contrat_code', 'code');
    }

    public function utilisateur(): HasOne
    {
        return $this->hasOne(Utilisateur::class, 'matricule', 'matricule');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(Enfant::class, 'matricule', 'matricule');
    }

    public function affectations(): HasMany
    {
        return $this->hasMany(AffectationAgent::class, 'matricule', 'matricule');
    }

    public function periodesService(): HasMany
    {
        return $this->hasMany(PeriodeService::class, 'matricule', 'matricule');
    }

    public function soldesAnnuels(): HasMany
    {
        return $this->hasMany(SoldeAnnuel::class, 'matricule', 'matricule');
    }

    public function mouvementsSolde(): HasMany
    {
        return $this->hasMany(MouvementSolde::class, 'matricule', 'matricule');
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(DemandeConge::class, 'matricule', 'matricule');
    }

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(PieceJointe::class, 'matricule', 'matricule');
    }

    public function sorties(): HasMany
    {
        return $this->hasMany(SortieAgent::class, 'matricule', 'matricule');
    }

    public function reclamations(): HasMany
    {
        return $this->hasMany(ReclamationSolde::class, 'matricule', 'matricule');
    }
}
