<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AliasReferentiel extends Model
{
    protected $table = 'alias_referentiel';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'referentiel',
        'valeur_brute',
        'cible_code',
        'cible_id',
        'statut',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'cible_id' => 'integer',
            'cree_le' => 'datetime',
        ];
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }
}
