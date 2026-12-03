<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneTableau extends Model
{
    protected $table = 'lignes_tableau';
    public $timestamps = false;

    protected $fillable = [
        'tableau_id',
        'demande_numero',
        'rang',
        'valeurs',
    ];

    protected function casts(): array
    {
        return [
            'rang' => 'integer',
            'valeurs' => 'array',
        ];
    }

    public function tableau(): BelongsTo
    {
        return $this->belongsTo(TableauMensuel::class, 'tableau_id');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }
}
