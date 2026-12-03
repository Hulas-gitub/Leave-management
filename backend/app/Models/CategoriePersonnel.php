<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriePersonnel extends Model
{
    protected $table = 'categories_personnel';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'libelle',
        'bareme_id',
        'date_effet',
        'regles',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'date_effet' => 'date',
            'regles' => 'array',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function bareme(): BelongsTo
    {
        return $this->belongsTo(Bareme::class, 'bareme_id');
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class, 'categorie_id');
    }
}
