<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnomalieDonnee extends Model
{
    protected $table = 'anomalies_donnees';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'importation_id',
        'numero_ligne',
        'matricule',
        'champ',
        'valeur_brute',
        'code_anomalie',
        'gravite',
        'statut',
        'commentaire',
        'traite_par',
        'traite_le',
    ];

    protected function casts(): array
    {
        return [
            'numero_ligne' => 'integer',
            'traite_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function importation(): BelongsTo
    {
        return $this->belongsTo(Importation::class, 'importation_id');
    }

    public function traiteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'traite_par');
    }
}
