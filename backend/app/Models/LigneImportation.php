<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneImportation extends Model
{
    protected $table = 'lignes_importation';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'importation_id',
        'numero_ligne',
        'donnees',
        'erreurs',
        'statut',
        'entite_cle',
    ];

    protected function casts(): array
    {
        return [
            'numero_ligne' => 'integer',
            'donnees' => 'array',
            'erreurs' => 'array',
            'cree_le' => 'datetime',
        ];
    }

    public function importation(): BelongsTo
    {
        return $this->belongsTo(Importation::class, 'importation_id');
    }
}
