<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImpactJourDecrete extends Model
{
    protected $table = 'impacts_jour_decrete';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'jour_ferie_date',
        'demande_numero',
        'date_fin_avant',
        'date_reprise_avant',
        'date_fin_apres',
        'date_reprise_apres',
        'statut',
        'document_rectificatif_id',
        'lot_rectificatif_id',
        'confirme_par',
        'confirme_le',
    ];

    protected function casts(): array
    {
        return [
            'jour_ferie_date' => 'date',
            'date_fin_avant' => 'date',
            'date_reprise_avant' => 'date',
            'date_fin_apres' => 'date',
            'date_reprise_apres' => 'date',
            'confirme_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function jourFerie(): BelongsTo
    {
        return $this->belongsTo(JourFerie::class, 'jour_ferie_date', 'date_jour');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function documentRectificatif(): BelongsTo
    {
        return $this->belongsTo(DocumentGenere::class, 'document_rectificatif_id');
    }

    public function lotRectificatif(): BelongsTo
    {
        return $this->belongsTo(LotExportation::class, 'lot_rectificatif_id');
    }

    public function confirmateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'confirme_par');
    }
}
