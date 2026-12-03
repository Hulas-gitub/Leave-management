<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepriseService extends Model
{
    protected $table = 'reprises_service';
    protected $primaryKey = 'demande_numero';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'demande_numero',
        'date_reprise_prevue',
        'date_reprise_reelle',
        'statut',
        'confirmee_par',
        'confirmee_le',
        'certificat_reprise_id',
        'nb_relances',
        'derniere_relance_le',
        'commentaire',
    ];

    protected function casts(): array
    {
        return [
            'date_reprise_prevue' => 'date',
            'date_reprise_reelle' => 'date',
            'retard_jours' => 'integer',
            'confirmee_le' => 'datetime',
            'nb_relances' => 'integer',
            'derniere_relance_le' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function confirmateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'confirmee_par');
    }

    public function certificat(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class, 'certificat_reprise_id');
    }
}
