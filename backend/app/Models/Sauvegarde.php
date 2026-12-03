<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sauvegarde extends Model
{
    protected $table = 'sauvegardes';
    public $timestamps = false;

    protected $fillable = [
        'type',
        'debut',
        'fin',
        'taille_octets',
        'statut',
        'chemin',
        'empreinte',
        'test_restauration_le',
        'test_restauration_ok',
    ];

    protected function casts(): array
    {
        return [
            'debut' => 'datetime',
            'fin' => 'datetime',
            'taille_octets' => 'integer',
            'test_restauration_le' => 'datetime',
            'test_restauration_ok' => 'boolean',
        ];
    }
}
