<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EffectifMinimal extends Model
{
    protected $table = 'effectifs_minimaux';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'unite_code',
        'seuil',
        'unite_seuil',
        'mode',
        'date_effet',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'seuil' => 'decimal:2',
            'date_effet' => 'date',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'unite_code', 'code');
    }
}
