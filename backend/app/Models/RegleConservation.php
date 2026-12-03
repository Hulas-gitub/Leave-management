<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegleConservation extends Model
{
    protected $table = 'regles_conservation';
    protected $primaryKey = 'type_piece';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'type_piece',
        'duree_annees',
        'action_fin',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'duree_annees' => 'integer',
            'actif' => 'boolean',
        ];
    }
}
