<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UniteOrganisation extends Model
{
    protected $table = 'unites_organisation';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'code',
        'parent_code',
        'type',
        'libelle',
        'ordre_affichage',
        'actif',
        'supprime',
    ];

    protected function casts(): array
    {
        return [
            'ordre_affichage' => 'integer',
            'actif' => 'boolean',
            'supprime' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_code', 'code');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_code', 'code');
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class, 'unite_code', 'code');
    }

    public function responsables(): HasMany
    {
        return $this->hasMany(ResponsableUnite::class, 'unite_code', 'code');
    }

    public function effectifsMinimaux(): HasMany
    {
        return $this->hasMany(EffectifMinimal::class, 'unite_code', 'code');
    }
}
