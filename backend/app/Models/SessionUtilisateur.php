<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionUtilisateur extends Model
{
    protected $table = 'sessions_utilisateur';
    protected $primaryKey = 'session_id';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'session_id',
        'utilisateur_id',
        'adresse_ip',
        'navigateur',
        'debut',
        'derniere_activite',
        'expire_le',
        'revoquee_le',
        'revoquee_par',
    ];

    protected function casts(): array
    {
        return [
            'debut' => 'datetime',
            'derniere_activite' => 'datetime',
            'expire_le' => 'datetime',
            'revoquee_le' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function revocateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'revoquee_par');
    }
}
