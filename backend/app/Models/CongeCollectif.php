<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CongeCollectif extends Model
{
    protected $table = 'conges_collectifs';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'libelle',
        'perimetre_unite_code',
        'date_debut',
        'date_fin',
        'statut',
        'cree_par',
        'valide_par',
        'valide_le',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'valide_le' => 'datetime',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'perimetre_unite_code', 'code');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par');
    }

    public function exclusions(): HasMany
    {
        return $this->hasMany(ExclusionCongeCollectif::class, 'conge_collectif_id');
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(DemandeConge::class, 'conge_collectif_id');
    }
}
