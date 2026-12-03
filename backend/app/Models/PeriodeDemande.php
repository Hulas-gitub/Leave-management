<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeriodeDemande extends Model
{
    protected $table = 'periodes_demande';
    public $timestamps = false;

    protected $fillable = [
        'demande_numero',
        'date_debut',
        'date_fin',
        'jours',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'jours' => 'decimal:2',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }
}
