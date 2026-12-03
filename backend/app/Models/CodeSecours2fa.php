<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodeSecours2fa extends Model
{
    protected $table = 'codes_secours_2fa';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = null;

    protected $fillable = [
        'utilisateur_id',
        'empreinte_code',
        'utilise_le',
    ];

    protected $hidden = [
        'empreinte_code',
    ];

    protected function casts(): array
    {
        return [
            'utilise_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}
