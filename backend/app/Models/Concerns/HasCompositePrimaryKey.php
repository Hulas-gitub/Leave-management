<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Permet à Eloquent de gérer les tables à clé primaire composite
 * (ex. soldes_annuels, lignes_cloture, traitements_mensuels).
 */
trait HasCompositePrimaryKey
{
    protected function setKeysForSaveQuery($query): Builder
    {
        foreach ((array) $this->getKeyName() as $key) {
            $query->where($key, '=', $this->getOriginal($key) ?? $this->getAttribute($key));
        }

        return $query;
    }

    public function getKey()
    {
        $attributes = [];
        foreach ((array) $this->getKeyName() as $key) {
            $attributes[$key] = $this->getAttribute($key);
        }

        return $attributes;
    }
}
