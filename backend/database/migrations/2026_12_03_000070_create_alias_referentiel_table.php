<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS alias_referentiel (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  referentiel ENUM('unite','zone','poste','civilite','type_contrat','categorie') NOT NULL,
  valeur_brute VARCHAR(255) NOT NULL,
  cle_normalisee VARCHAR(255) GENERATED ALWAYS AS (UPPER(TRIM(valeur_brute))) STORED,
  cible_code VARCHAR(50) NULL,
  cible_id BIGINT UNSIGNED NULL,
  statut ENUM('propose','valide','rejete') NOT NULL DEFAULT 'propose',
  cree_par BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_alias (referentiel, cle_normalisee),
  KEY idx_alias_statut (statut, referentiel),
  CONSTRAINT fk_alias_auteur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT ctrl_alias_cible CHECK (cible_code IS NOT NULL OR cible_id IS NOT NULL OR statut <> 'valide')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('alias_referentiel');
        Schema::enableForeignKeyConstraints();
    }
};
