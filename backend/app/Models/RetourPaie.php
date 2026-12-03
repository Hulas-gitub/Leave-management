<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetourPaie extends Model
{
    protected $table = 'retours_paie';
    public $timestamps = false;

    protected $fillable = [
        'lot_id',
        'fichier',
        'depose_par',
        'depose_le',
        'nb_traites',
        'nb_rejets',
    ];

    protected function casts(): array
    {
        return [
            'depose_le' => 'datetime',
            'nb_traites' => 'integer',
            'nb_rejets' => 'integer',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(LotExportation::class, 'lot_id');
    }

    public function deposant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'depose_par');
    }
}
