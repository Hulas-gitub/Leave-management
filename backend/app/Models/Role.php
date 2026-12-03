<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $table = 'roles';
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'code',
        'libelle',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
        ];
    }

    public function utilisateurs(): BelongsToMany
    {
        return $this->belongsToMany(Utilisateur::class, 'role_utilisateur', 'role_code', 'utilisateur_id', 'code', 'id')
            ->withPivot(['attribue_par', 'attribue_le']);
    }

    public function droits(): BelongsToMany
    {
        return $this->belongsToMany(Droit::class, 'droit_role', 'role_code', 'droit_code', 'code', 'code');
    }
}
