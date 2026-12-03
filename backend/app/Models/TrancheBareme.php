<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrancheBareme extends Model
{
    protected $table = 'tranches_bareme';
    public $timestamps = false;

    protected $fillable = [
        'bareme_id',
        'annees_min',
        'annees_max',
        'jours',
    ];

    protected function casts(): array
    {
        return [
            'annees_min' => 'integer',
            'annees_max' => 'integer',
            'jours' => 'decimal:2',
        ];
    }

    public function bareme(): BelongsTo
    {
        return $this->belongsTo(Bareme::class, 'bareme_id');
    }
}
