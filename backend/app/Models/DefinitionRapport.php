<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DefinitionRapport extends Model
{
    protected $table = 'definitions_rapports';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'code',
        'libelle',
        'description',
        'roles_autorises',
        'parametres_schema',
        'filigrane',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'roles_autorises' => 'array',
            'parametres_schema' => 'array',
            'filigrane' => 'boolean',
            'actif' => 'boolean',
        ];
    }

    public function rapportsGeneres(): HasMany
    {
        return $this->hasMany(RapportGenere::class, 'rapport_code', 'code');
    }
}
