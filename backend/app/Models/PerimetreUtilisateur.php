<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerimetreUtilisateur extends Model
{
    protected $table = 'perimetres_utilisateur';
    public $timestamps = false;

    protected $fillable = [
        'utilisateur_id',
        'unite_code',
        'zone_code',
    ];

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function unite(): BelongsTo
    {
        return $this->belongsTo(UniteOrganisation::class, 'unite_code', 'code');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ZoneAffectation::class, 'zone_code', 'code');
    }
}
