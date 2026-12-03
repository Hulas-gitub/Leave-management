<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bareme extends Model
{
    protected $table = 'baremes';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'libelle',
        'date_effet',
        'renseigne',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'date_effet' => 'date',
            'renseigne' => 'boolean',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function tranches(): HasMany
    {
        return $this->hasMany(TrancheBareme::class, 'bareme_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(CategoriePersonnel::class, 'bareme_id');
    }
}
