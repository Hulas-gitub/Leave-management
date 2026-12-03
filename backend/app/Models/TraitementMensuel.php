<?php

namespace App\Models;

use App\Models\Concerns\HasCompositePrimaryKey;
use Illuminate\Database\Eloquent\Model;

class TraitementMensuel extends Model
{
    use HasCompositePrimaryKey;

    protected $table = 'traitements_mensuels';
    protected $primaryKey = ['annee', 'mois'];
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'annee',
        'mois',
        'statut',
        'nb_agents',
        'nb_credits',
        'debut',
        'fin',
        'erreur',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'mois' => 'integer',
            'nb_agents' => 'integer',
            'nb_credits' => 'integer',
            'debut' => 'datetime',
            'fin' => 'datetime',
        ];
    }
}
