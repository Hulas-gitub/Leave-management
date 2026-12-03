<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enfant extends Model
{
    protected $table = 'enfants';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'matricule',
        'nom',
        'prenoms',
        'date_naissance',
        'justificatif_id',
        'compte_dans_calcul',
        'date_sortie_calcul',
        'supprime',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'date_sortie_calcul' => 'date',
            'compte_dans_calcul' => 'boolean',
            'supprime' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function justificatif(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class, 'justificatif_id');
    }
}
