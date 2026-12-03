<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodeService extends Model
{
    protected $table = 'periodes_service';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'matricule',
        'type',
        'date_debut',
        'date_fin',
        'compte_anciennete',
        'compte_droit_conge',
        'motif',
        'piece_id',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'compte_anciennete' => 'boolean',
            'compte_droit_conge' => 'boolean',
            'cree_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function piece(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class, 'piece_id');
    }
}
