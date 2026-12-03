<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MouvementSolde extends Model
{
    protected $table = 'mouvements_solde';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'matricule',
        'annee',
        'date_effet',
        'nature',
        'jours',
        'mois_acquisition',
        'justification',
        'demande_numero',
        'auteur_id',
        'valide_par',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'ordre' => 'integer',
            'date_effet' => 'date',
            'jours' => 'decimal:2',
            'solde_apres' => 'decimal:2',
            'cree_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par');
    }
}
