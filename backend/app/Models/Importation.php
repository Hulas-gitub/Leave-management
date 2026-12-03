<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Importation extends Model
{
    protected $table = 'importations';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'type',
        'mode',
        'fichier',
        'cree_par',
        'lignes_lues',
        'lignes_valides',
        'lignes_anomalie',
        'lignes_rejetees',
        'statut',
        'applique_par',
        'applique_le',
    ];

    protected function casts(): array
    {
        return [
            'lignes_lues' => 'integer',
            'lignes_valides' => 'integer',
            'lignes_anomalie' => 'integer',
            'lignes_rejetees' => 'integer',
            'applique_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }

    public function appliquePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'applique_par');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneImportation::class, 'importation_id');
    }

    public function anomalies(): HasMany
    {
        return $this->hasMany(AnomalieDonnee::class, 'importation_id');
    }
}
