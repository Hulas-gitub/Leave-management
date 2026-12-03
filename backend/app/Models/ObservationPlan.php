<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObservationPlan extends Model
{
    protected $table = 'observations_plan';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'plan_id',
        'auteur_id',
        'unite_code',
        'texte',
    ];

    protected function casts(): array
    {
        return [
            'cree_le' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanConges::class, 'plan_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'unite_code', 'code');
    }
}
