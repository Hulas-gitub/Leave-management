<?php

namespace App\Models;

use App\Models\Concerns\HasCompositePrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoldeAnnuel extends Model
{
    use HasCompositePrimaryKey;

    protected $table = 'soldes_annuels';
    protected $primaryKey = ['matricule', 'annee'];
    public $incrementing = false;

    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'matricule',
        'annee',
        'reporte_entrant',
        'acquis',
        'jours_anciennete',
        'jours_enfants',
        'consomme',
        'reserve',
        'expire',
        'fiabilite',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'reporte_entrant' => 'decimal:2',
            'acquis' => 'decimal:2',
            'jours_anciennete' => 'decimal:2',
            'jours_enfants' => 'decimal:2',
            'consomme' => 'decimal:2',
            'reserve' => 'decimal:2',
            'expire' => 'decimal:2',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementSolde::class, 'matricule', 'matricule')
            ->where('annee', $this->annee);
    }

    public function getSoldeDisponibleAttribute(): float
    {
        return (float) (
            $this->reporte_entrant
            + $this->acquis
            + $this->jours_anciennete
            + $this->jours_enfants
            - $this->consomme
            - $this->reserve
            - $this->expire
        );
    }
}
