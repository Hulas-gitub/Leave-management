<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CongeMaternite extends Model
{
    protected $table = 'conges_maternite';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'demande_numero',
        'date_presumee_accouchement',
        'date_accouchement_reelle',
        'nombre_naissances',
        'prolongation_maladie',
        'semaines_prenatal',
        'semaines_postnatal',
        'semaines_prolongation_maladie',
        'semaines_supplementaires_naissances_multiples',
        'date_debut_prenatal',
        'date_fin_prenatal',
        'date_debut_postnatal',
        'date_fin_postnatal',
        'rappel_envoye',
    ];

    protected function casts(): array
    {
        return [
            'date_presumee_accouchement' => 'date',
            'date_accouchement_reelle' => 'date',
            'date_debut_prenatal' => 'date',
            'date_fin_prenatal' => 'date',
            'date_debut_postnatal' => 'date',
            'date_fin_postnatal' => 'date',
            'nombre_naissances' => 'integer',
            'prolongation_maladie' => 'boolean',
            'semaines_prenatal' => 'integer',
            'semaines_postnatal' => 'integer',
            'semaines_prolongation_maladie' => 'integer',
            'semaines_supplementaires_naissances_multiples' => 'integer',
            'rappel_envoye' => 'boolean',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeConge::class, 'demande_numero', 'numero');
    }
}
