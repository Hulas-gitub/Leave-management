<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModeleDocument extends Model
{
    protected $table = 'modeles_documents';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'code',
        'version',
        'libelle',
        'chemin_fichier',
        'empreinte',
        'actif',
        'cree_par',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'actif' => 'boolean',
            'cree_le' => 'datetime',
        ];
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'cree_par');
    }

    public function documentsGeneres(): HasMany
    {
        return $this->hasMany(DocumentGenere::class, 'modele_id');
    }
}
