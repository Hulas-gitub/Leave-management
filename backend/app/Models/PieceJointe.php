<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PieceJointe extends Model
{
    protected $table = 'pieces_jointes';
    public $timestamps = false;

    protected $fillable = [
        'matricule',
        'demande_numero',
        'type',
        'fichier_chiffre',
        'nom_origine',
        'type_mime',
        'taille_octets',
        'empreinte',
        'version',
        'piece_precedente_id',
        'sensible',
        'texte_ocr_chiffre',
        'confiance_moyenne',
        'statut',
        'date_document',
        'conservation_jusqu_au',
        'ajoute_par',
        'ajoute_le',
        'supprime',
    ];

    protected $hidden = [
        'texte_ocr_chiffre',
    ];

    protected function casts(): array
    {
        return [
            'taille_octets' => 'integer',
            'version' => 'integer',
            'sensible' => 'boolean',
            'confiance_moyenne' => 'decimal:2',
            'date_document' => 'date',
            'conservation_jusqu_au' => 'date',
            'ajoute_le' => 'datetime',
            'supprime' => 'boolean',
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

    public function piecePrecedente(): BelongsTo
    {
        return $this->belongsTo(self::class, 'piece_precedente_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'ajoute_par');
    }

    public function traitementsOcr(): HasMany
    {
        return $this->hasMany(TraitementOcr::class, 'piece_id');
    }
}
