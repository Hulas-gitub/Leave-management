<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TableauMensuel extends Model
{
    protected $table = 'tableaux_mensuels';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'annee',
        'mois',
        'type_conge_code',
        'statut',
        'vise_par',
        'valide_par',
        'date_validation',
        'lot_id',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'mois' => 'integer',
            'date_validation' => 'datetime',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function typeConge(): BelongsTo
    {
        return $this->belongsTo(TypeConge::class, 'type_conge_code', 'code');
    }

    public function viseur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'vise_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LotExportation::class, 'lot_id');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneTableau::class, 'tableau_id');
    }
}
