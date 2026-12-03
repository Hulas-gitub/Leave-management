<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TentativeConnexion extends Model
{
    protected $table = 'tentatives_connexion';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'identifiant',
        'utilisateur_id',
        'adresse_ip',
        'succes',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'succes' => 'boolean',
            'cree_le' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}
