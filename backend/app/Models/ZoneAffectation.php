<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ZoneAffectation extends Model
{
    protected $table = 'zones_affectation';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'code',
        'libelle',
        'ordre_affichage',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'ordre_affichage' => 'integer',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class, 'zone_code', 'code');
    }
}
