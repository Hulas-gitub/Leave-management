<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TraitementOcr extends Model
{
    protected $table = 'traitements_ocr';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'piece_id',
        'statut',
        'champs_extraits',
        'confiances',
        'matricule_propose',
        'demande_numero_propose',
        'tentatives',
        'erreur',
        'debut',
        'fin',
    ];

    protected function casts(): array
    {
        return [
            'champs_extraits' => 'array',
            'confiances' => 'array',
            'tentatives' => 'integer',
            'debut' => 'datetime',
            'fin' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function piece(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class, 'piece_id');
    }

    public function agentPropose(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule_propose', 'matricule');
    }

    public function demandeProposee(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero_propose', 'numero');
    }
}
