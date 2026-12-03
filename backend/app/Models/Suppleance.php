<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Suppleance extends Model
{
    protected $table = 'suppleances';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'delegant_id',
        'suppleant_id',
        'date_debut',
        'date_fin',
        'perimetre_unite_code',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'cree_le' => 'datetime',
        ];
    }

    public function delegant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'delegant_id');
    }

    public function suppleant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'suppleant_id');
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'perimetre_unite_code', 'code');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }
}
