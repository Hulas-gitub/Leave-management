<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SortieAgent extends Model
{
    protected $table = 'sorties_agent';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'matricule',
        'date_sortie',
        'piece_justificative_id',
        'motif',
        'annees_service',
        'mois_service',
        'jours_service',
        'jours_acquis',
        'jours_pris',
        'jours_en_cours',
        'jours_reserves_annules',
        'jours_a_indemniser',
        'jours_a_retenir',
        'statut',
        'vise_par',
        'valide_par',
        'valide_le',
        'regles_figees',
    ];

    protected function casts(): array
    {
        return [
            'date_sortie' => 'date',
            'annees_service' => 'integer',
            'mois_service' => 'integer',
            'jours_service' => 'integer',
            'jours_acquis' => 'decimal:2',
            'jours_pris' => 'decimal:2',
            'jours_en_cours' => 'decimal:2',
            'jours_reserves_annules' => 'decimal:2',
            'jours_a_indemniser' => 'decimal:2',
            'jours_a_retenir' => 'decimal:2',
            'valide_le' => 'datetime',
            'regles_figees' => 'array',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function pieceJustificative(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class, 'piece_justificative_id');
    }

    public function viseur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'vise_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par');
    }
}
