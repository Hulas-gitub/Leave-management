<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeContrat extends Model
{
    protected $table = 'types_contrat';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'code',
        'libelle',
        'a_date_fin',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'a_date_fin' => 'boolean',
            'actif' => 'boolean',
        ];
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class, 'type_contrat_code', 'code');
    }
}
