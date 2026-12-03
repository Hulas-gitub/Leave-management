<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Parametre extends Model
{
    protected $table = 'parametres';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'cle',
        'valeur',
        'portee_unite_code',
        'portee_categorie_id',
        'date_effet',
        'statut',
        'cree_par',
        'valide_par',
        'valide_le',
    ];

    protected function casts(): array
    {
        return [
            'valeur' => 'array',
            'date_effet' => 'date',
            'valide_le' => 'datetime',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'portee_unite_code', 'code');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategoriePersonnel::class, 'portee_categorie_id');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par');
    }
}
