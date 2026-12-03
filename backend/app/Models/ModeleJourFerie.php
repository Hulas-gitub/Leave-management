<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModeleJourFerie extends Model
{
    protected $table = 'modeles_jours_feries';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'code',
        'libelle',
        'type_regle',
        'mois',
        'jour',
        'decalage_paques',
        'chome',
        'paye',
        'date_effet',
        'date_fin_effet',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'mois' => 'integer',
            'jour' => 'integer',
            'decalage_paques' => 'integer',
            'chome' => 'boolean',
            'paye' => 'boolean',
            'date_effet' => 'date',
            'date_fin_effet' => 'date',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function joursFeries(): HasMany
    {
        return $this->hasMany(JourFerie::class, 'modele_code', 'code');
    }
}
