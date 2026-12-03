<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeConge extends Model
{
    protected $table = 'types_conge';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'code',
        'libelle',
        'decompte',
        'deduit_du_solde',
        'effet_acquisition',
        'plafond_maintien_acquisition_jours',
        'pieces_obligatoires',
        'code_paie',
        'duree_max_jours',
        'preavis_jours',
        'fractionnable',
        'couleur_calendrier',
        'ordre_affichage',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'deduit_du_solde' => 'boolean',
            'plafond_maintien_acquisition_jours' => 'decimal:2',
            'pieces_obligatoires' => 'array',
            'duree_max_jours' => 'decimal:2',
            'preavis_jours' => 'integer',
            'fractionnable' => 'boolean',
            'ordre_affichage' => 'integer',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(DemandeConge::class, 'type_conge_code', 'code');
    }
}
