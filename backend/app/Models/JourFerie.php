<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JourFerie extends Model
{
    protected $table = 'jours_feries';
    protected $primaryKey = 'date_jour';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'date_jour',
        'libelle',
        'source',
        'modele_code',
        'chome',
        'paye',
        'recuperable',
        'reference_communique',
        'publie_le',
        'saisi_par',
        'saisi_le',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'date_jour' => 'date',
            'annee' => 'integer',
            'chome' => 'boolean',
            'paye' => 'boolean',
            'recuperable' => 'boolean',
            'publie_le' => 'date',
            'saisi_le' => 'datetime',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function modele(): BelongsTo
    {
        return $this->belongsTo(ModeleJourFerie::class, 'modele_code', 'code');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'saisi_par');
    }

    public function impacts(): HasMany
    {
        return $this->hasMany(ImpactJourDecrete::class, 'jour_ferie_date', 'date_jour');
    }
}
