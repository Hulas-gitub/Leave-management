<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DemandeConge extends Model
{
    protected $table = 'demandes_conge';
    protected $primaryKey = 'numero';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'numero',
        'matricule',
        'type_conge_code',
        'evenement_permission_id',
        'demande_origine_numero',
        'date_demande',
        'date_reception',
        'canal_depot',
        'date_debut',
        'jours_demandes',
        'date_fin',
        'date_reprise_prevue',
        'duree_jours_ouvrables',
        'duree_jours_calendaires',
        'date_reprise_reelle',
        'date_depart_reel',
        'interimaire_matricule',
        'contact_pendant_conge',
        'motif',
        'date_certificat_medical',
        'duree_certificat_jours',
        'intitule_formation',
        'organisme_formation',
        'quitte_territoire',
        'destination',
        'jours_approuves',
        'jours_a_reporter',
        'statut',
        'origine',
        'avant_application',
        'jours_deja_deduits',
        'date_imputation',
        'imputee',
        'solde_avant',
        'solde_apres',
        'calcul_fige',
        'ligne_plan_id',
        'conge_collectif_id',
        'date_interruption',
        'jours_restitues',
        'motif_fin_anticipee',
        'cree_par',
        'supprime',
    ];

    protected function casts(): array
    {
        return [
            'date_demande' => 'date',
            'date_reception' => 'date',
            'date_debut' => 'date',
            'date_fin' => 'date',
            'date_reprise_prevue' => 'date',
            'date_reprise_reelle' => 'date',
            'date_depart_reel' => 'date',
            'date_certificat_medical' => 'date',
            'date_imputation' => 'date',
            'date_interruption' => 'date',
            'jours_demandes' => 'decimal:2',
            'duree_jours_ouvrables' => 'decimal:2',
            'duree_jours_calendaires' => 'decimal:2',
            'duree_certificat_jours' => 'decimal:2',
            'jours_approuves' => 'decimal:2',
            'jours_a_reporter' => 'decimal:2',
            'solde_avant' => 'decimal:2',
            'solde_apres' => 'decimal:2',
            'jours_restitues' => 'decimal:2',
            'quitte_territoire' => 'boolean',
            'avant_application' => 'boolean',
            'jours_deja_deduits' => 'boolean',
            'imputee' => 'boolean',
            'supprime' => 'boolean',
            'calcul_fige' => 'array',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function typeConge(): BelongsTo
    {
        return $this->belongsTo(TypeConge::class, 'type_conge_code', 'code');
    }

    public function evenementPermission(): BelongsTo
    {
        return $this->belongsTo(EvenementPermission::class, 'evenement_permission_id');
    }

    public function demandeOrigine(): BelongsTo
    {
        return $this->belongsTo(self::class, 'demande_origine_numero', 'numero');
    }

    public function interimaire(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'interimaire_matricule', 'matricule');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }

    public function lignePlan(): BelongsTo
    {
        return $this->belongsTo(LignePlan::class, 'ligne_plan_id');
    }

    public function congeCollectif(): BelongsTo
    {
        return $this->belongsTo(CongeCollectif::class, 'conge_collectif_id');
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(PeriodeDemande::class, 'demande_numero', 'numero');
    }

    public function maternite(): HasOne
    {
        return $this->hasOne(CongeMaternite::class, 'demande_numero', 'numero');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(Validation::class, 'demande_numero', 'numero');
    }

    public function derogations(): HasMany
    {
        return $this->hasMany(Derogation::class, 'demande_numero', 'numero');
    }

    public function historiqueStatuts(): HasMany
    {
        return $this->hasMany(HistoriqueStatutDemande::class, 'demande_numero', 'numero');
    }

    public function reprise(): HasOne
    {
        return $this->hasOne(RepriseService::class, 'demande_numero', 'numero');
    }

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(PieceJointe::class, 'demande_numero', 'numero');
    }

    public function documentsGeneres(): HasMany
    {
        return $this->hasMany(DocumentGenere::class, 'demande_numero', 'numero');
    }

    public function mouvementsSolde(): HasMany
    {
        return $this->hasMany(MouvementSolde::class, 'demande_numero', 'numero');
    }
}
