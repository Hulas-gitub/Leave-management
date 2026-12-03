<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReclamationSolde extends Model
{
    protected $table = 'reclamations_solde';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'matricule',
        'date_reclamation',
        'objet',
        'reponse',
        'traite_par',
        'mouvement_id',
        'statut',
    ];

    protected function casts(): array
    {
        return [
            'date_reclamation' => 'date',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function traiteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'traite_par');
    }

    public function mouvement(): BelongsTo
    {
        return $this->belongsTo(MouvementSolde::class, 'mouvement_id');
    }
}
