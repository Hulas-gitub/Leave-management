<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LotExportation extends Model
{
    protected $table = 'lots_exportation';
    public const CREATED_AT = 'cree_le';
    public const UPDATED_AT = 'modifie_le';

    protected $fillable = [
        'numero',
        'periode',
        'type_exportation',
        'version',
        'lot_origine_id',
        'gabarit_id',
        'tableau_id',
        'statut',
        'empreinte',
        'valide_par',
        'valide_le',
        'telecharge_par',
        'telecharge_le',
        'traite_par',
        'traite_le',
    ];

    protected function casts(): array
    {
        return [
            'valide_le' => 'datetime',
            'telecharge_le' => 'datetime',
            'traite_le' => 'datetime',
            'cree_le' => 'datetime',
            'modifie_le' => 'datetime',
        ];
    }

    public function lotOrigine(): BelongsTo
    {
        return $this->belongsTo(self::class, 'lot_origine_id');
    }

    public function gabarit(): BelongsTo
    {
        return $this->belongsTo(GabaritExportation::class, 'gabarit_id');
    }

    public function tableau(): BelongsTo
    {
        return $this->belongsTo(TableauMensuel::class, 'tableau_id');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par');
    }

    public function telechargeur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'telecharge_par');
    }

    public function traiteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'traite_par');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneExportation::class, 'lot_id');
    }

    public function retoursPaie(): HasMany
    {
        return $this->hasMany(RetourPaie::class, 'lot_id');
    }

    public function ecarts(): HasMany
    {
        return $this->hasMany(EcartRapprochement::class, 'lot_id');
    }
}
