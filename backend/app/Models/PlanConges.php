<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanConges extends Model
{
    protected $table = 'plans_conges';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'nom',
        'nature',
        'plan_parent_id',
        'perimetre',
        'empreinte_perimetre',
        'horizon_debut',
        'horizon_annees',
        'statut',
        'valide_par',
        'valide_le',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'perimetre' => 'array',
            'horizon_debut' => 'integer',
            'horizon_annees' => 'integer',
            'valide_le' => 'datetime',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'plan_parent_id');
    }

    public function scenarios(): HasMany
    {
        return $this->hasMany(self::class, 'plan_parent_id');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LignePlan::class, 'plan_id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(ObservationPlan::class, 'plan_id');
    }
}
