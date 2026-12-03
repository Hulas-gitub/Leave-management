<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvenementPermission extends Model
{
    protected $table = 'evenements_permission';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'code',
        'libelle',
        'jours',
        'date_effet',
        'renseigne',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'jours' => 'decimal:2',
            'date_effet' => 'date',
            'renseigne' => 'boolean',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(DemandeConge::class, 'evenement_permission_id');
    }
}
