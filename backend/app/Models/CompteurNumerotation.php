<?php

namespace App\Models;

use App\Models\Concerns\HasCompositePrimaryKey;
use Illuminate\Database\Eloquent\Model;

class CompteurNumerotation extends Model
{
    use HasCompositePrimaryKey;

    protected $table = 'compteurs_numerotation';
    protected $primaryKey = ['code', 'annee'];
    public $incrementing = false;
    public const CREATED_AT = null;
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'code',
        'annee',
        'dernier_numero',
    ];

    protected function casts(): array
    {
        return [
            'annee' => 'integer',
            'dernier_numero' => 'integer',
            'modifie_le' => 'datetime',
        ];
    }
}
