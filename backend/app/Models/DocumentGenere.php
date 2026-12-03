<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentGenere extends Model
{
    protected $table = 'documents_generes';
    public $timestamps = false;

    protected $fillable = [
        'type',
        'numero_ordre',
        'matricule',
        'demande_numero',
        'modele_id',
        'version_modele',
        'fichier_chiffre',
        'empreinte',
        'signe_scanne_id',
        'genere_par',
        'genere_le',
    ];

    protected function casts(): array
    {
        return [
            'version_modele' => 'integer',
            'genere_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }

    public function modele(): BelongsTo
    {
        return $this->belongsTo(ModeleDocument::class, 'modele_id');
    }

    public function scanSigne(): BelongsTo
    {
        return $this->belongsTo(PieceJointe::class, 'signe_scanne_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'genere_par');
    }
}
