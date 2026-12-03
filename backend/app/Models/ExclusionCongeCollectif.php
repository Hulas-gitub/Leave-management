<?php

namespace App\Models;

use App\Models\Concerns\HasCompositePrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExclusionCongeCollectif extends Model
{
    use HasCompositePrimaryKey;

    protected $table = 'exclusions_conge_collectif';
    protected $primaryKey = ['conge_collectif_id', 'matricule'];
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'conge_collectif_id',
        'matricule',
        'motif',
        'exclu_par',
        'exclu_le',
    ];

    protected function casts(): array
    {
        return [
            'exclu_le' => 'datetime',
        ];
    }

    public function congeCollectif(): BelongsTo
    {
        return $this->belongsTo(CongeCollectif::class, 'conge_collectif_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'matricule', 'matricule');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'exclu_par');
    }
}
