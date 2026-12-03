<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlerteMetier extends Model
{
    protected $table = 'alertes_metier';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'type',
        'gravite',
        'matricule',
        'demande_numero',
        'unite_code',
        'message',
        'statut',
        'assignee_id',
        'traitee_le',
    ];

    protected function casts(): array
    {
        return [
            'traitee_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'unite_code', 'code');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'assignee_id');
    }
}
