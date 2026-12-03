<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcartOuverture extends Model
{
    protected $table = 'ecarts_ouverture';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'matricule',
        'annee',
        'solde_declare',
        'solde_calcule',
        'ecart',
        'decision',
        'motif',
        'arbitre_par',
        'arbitre_le',
        'importation_id',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'solde_declare' => 'decimal:2',
            'solde_calcule' => 'decimal:2',
            'ecart' => 'decimal:2',
            'arbitre_le' => 'date',
            'cree_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function arbitre(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'arbitre_par');
    }

    public function importation(): BelongsTo
    {
        return $this->belongsTo(Importation::class, 'importation_id');
    }
}
