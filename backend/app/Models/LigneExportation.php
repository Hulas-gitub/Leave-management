<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneExportation extends Model
{
    protected $table = 'lignes_exportation';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'lot_id',
        'matricule',
        'demande_numero',
        'sortie_id',
        'type_conge',
        'date_debut',
        'date_fin',
        'jours',
        'signalee',
        'motif_signalement',
        'signalee_par',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'jours' => 'decimal:2',
            'signalee' => 'boolean',
            'cree_le' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LotExportation::class, 'lot_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function sortie(): BelongsTo
    {
        return $this->belongsTo(SortieAgent::class, 'sortie_id');
    }

    public function signaleePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'signalee_par');
    }
}
