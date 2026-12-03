<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcartRapprochement extends Model
{
    protected $table = 'ecarts_rapprochement';
    public $timestamps = false;

    protected $fillable = [
        'lot_id',
        'matricule',
        'jours_drh',
        'jours_paie',
        'cause',
        'traitement',
        'commentaire',
        'traite_par',
        'traite_le',
    ];

    protected function casts(): array
    {
        return [
            'jours_drh' => 'decimal:2',
            'jours_paie' => 'decimal:2',
            'traite_le' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LotExportation::class, 'lot_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function traiteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'traite_par');
    }
}
