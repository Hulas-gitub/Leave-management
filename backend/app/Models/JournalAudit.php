<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalAudit extends Model
{
    protected $table = 'journal_audit';
    public $timestamps = false;

    protected $fillable = [
        'horodatage',
        'utilisateur_id',
        'role',
        'poste',
        'action',
        'objet_type',
        'objet_cle',
        'avant',
        'apres',
        'empreinte',
        'empreinte_precedente',
    ];

    protected function casts(): array
    {
        return [
            'horodatage' => 'datetime',
            'avant' => 'array',
            'apres' => 'array',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}
