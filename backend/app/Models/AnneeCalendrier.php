<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnneeCalendrier extends Model
{
    protected $table = 'annees_calendrier';
    protected $primaryKey = 'annee';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'annee',
        'statut',
        'confirme_par',
        'confirme_le',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'confirme_le' => 'datetime',
        ];
    }

    public function confirmateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'confirme_par');
    }
}
