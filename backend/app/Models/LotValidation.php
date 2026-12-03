<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LotValidation extends Model
{
    protected $table = 'lots_validation';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'niveau',
        'unite_code',
        'nb_demandes',
        'commentaire',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'nb_demandes' => 'integer',
            'cree_le' => 'datetime',
        ];
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'unite_code', 'code');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(Validation::class, 'lot_validation_id');
    }
}
