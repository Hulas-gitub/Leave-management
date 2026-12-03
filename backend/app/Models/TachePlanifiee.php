<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TachePlanifiee extends Model
{
    protected $table = 'taches_planifiees';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'code',
        'libelle',
        'frequence',
        'derniere_execution',
        'dernier_statut',
        'dernier_message',
        'prochaine_execution',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'derniere_execution' => 'datetime',
            'prochaine_execution' => 'datetime',
            'actif' => 'boolean',
        ];
    }
}
