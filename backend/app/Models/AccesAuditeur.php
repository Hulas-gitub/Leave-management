<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccesAuditeur extends Model
{
    protected $table = 'acces_auditeur';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'utilisateur_id',
        'date_debut',
        'date_fin',
        'perimetre',
        'motif',
        'accorde_par',
        'revoque_le',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'perimetre' => 'array',
            'revoque_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function accordePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'accorde_par');
    }
}
