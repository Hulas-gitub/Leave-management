<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationMetier extends Model
{
    protected $table = 'notifications';
    public $timestamps = false;

    protected $fillable = [
        'destinataire_id',
        'type',
        'canal',
        'priorite',
        'objet_type',
        'objet_cle',
        'lien',
        'message',
        'lu',
        'date_notification',
        'envoye_le',
    ];

    protected function casts(): array
    {
        return [
            'lu' => 'boolean',
            'date_notification' => 'datetime',
            'envoye_le' => 'datetime',
        ];
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'destinataire_id');
    }
}
