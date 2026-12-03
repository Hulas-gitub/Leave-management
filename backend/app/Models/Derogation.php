<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Derogation extends Model
{
    protected $table = 'derogations';
    public $timestamps = false;

    protected $fillable = [
        'demande_numero',
        'motif',
        'piece_id',
        'accordee',
        'accordee_par',
        'decidee_le',
    ];

    protected function casts(): array
    {
        return [
            'accordee' => 'boolean',
            'decidee_le' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function piece(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class, 'piece_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'accordee_par');
    }
}
