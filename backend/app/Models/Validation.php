<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Validation extends Model
{
    protected $table = 'validations';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'demande_numero',
        'etape',
        'decision',
        'motif',
        'auteur_id',
        'par_delegation_de',
        'lot_validation_id',
    ];

    protected function casts(): array
    {
        return [
            'cree_le' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function delegant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'par_delegation_de');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LotValidation::class, 'lot_validation_id');
    }
}
