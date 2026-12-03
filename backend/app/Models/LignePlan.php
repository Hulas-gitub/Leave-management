<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LignePlan extends Model
{
    protected $table = 'lignes_plan';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'plan_id',
        'matricule',
        'date_debut',
        'date_fin',
        'jours',
        'type_conge_code',
        'statut',
        'demande_numero',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'jours' => 'decimal:2',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanConges::class, 'plan_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function typeConge(): BelongsTo
    {
        return $this->belongsTo(TypeConge::class, 'type_conge_code', 'code');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }
}
