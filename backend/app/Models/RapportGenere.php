<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportGenere extends Model
{
    protected $table = 'rapports_generes';
    public $timestamps = false;

    protected $fillable = [
        'rapport_code',
        'parametres',
        'a_la_date',
        'format',
        'fichier_chiffre',
        'empreinte',
        'genere_par',
        'genere_le',
    ];

    protected function casts(): array
    {
        return [
            'parametres' => 'array',
            'a_la_date' => 'date',
            'genere_le' => 'datetime',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(DefinitionRapport::class, 'rapport_code', 'code');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'genere_par');
    }
}
