<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GabaritExportation extends Model
{
    protected $table = 'gabarits_exportation';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'nom',
        'type_exportation',
        'colonnes',
        'format_date',
        'separateur',
        'encodage',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'colonnes' => 'array',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function lots(): HasMany
    {
        return $this->hasMany(LotExportation::class, 'gabarit_id');
    }
}
