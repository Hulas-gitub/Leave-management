<?php

namespace App\Models;

use App\Models\Concerns\HasCompositePrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneCloture extends Model
{
    use HasCompositePrimaryKey;

    protected $table = 'lignes_cloture';
    protected $primaryKey = ['annee', 'matricule'];
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'annee',
        'matricule',
        'solde_avant',
        'jours_reportes',
        'jours_expires',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'solde_avant' => 'decimal:2',
            'jours_reportes' => 'decimal:2',
            'jours_expires' => 'decimal:2',
        ];
    }

    public function cloture(): BelongsTo
    {
        return $this->belongsTo(ClotureAnnuelle::class, 'annee', 'annee');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }
}
