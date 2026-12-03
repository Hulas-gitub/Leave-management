<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClotureAnnuelle extends Model
{
    protected $table = 'clotures_annuelles';
    protected $primaryKey = 'annee';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'annee',
        'statut',
        'nb_agents',
        'total_reporte',
        'total_expire',
        'parametres_figes',
        'cloturee_par',
        'cloturee_le',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'nb_agents' => 'integer',
            'total_reporte' => 'decimal:2',
            'total_expire' => 'decimal:2',
            'parametres_figes' => 'array',
            'cloturee_le' => 'datetime',
        ];
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cloturee_par');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneCloture::class, 'annee', 'annee');
    }
}
