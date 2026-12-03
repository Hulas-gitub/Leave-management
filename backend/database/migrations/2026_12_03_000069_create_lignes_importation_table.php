<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS lignes_importation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  importation_id BIGINT UNSIGNED NOT NULL,
  numero_ligne INT UNSIGNED NOT NULL,
  donnees JSON NOT NULL,
  erreurs JSON NULL,
  statut ENUM('valide','anomalie','rejetee','exclue','appliquee') NOT NULL DEFAULT 'valide',
  entite_cle VARCHAR(64) NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_ligne_importation_numero (importation_id, numero_ligne),
  KEY idx_ligne_importation_statut (importation_id, statut),
  KEY idx_ligne_importation_entite (entite_cle),
  CONSTRAINT fk_ligne_importation_importation FOREIGN KEY (importation_id) REFERENCES importations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lignes_importation');
        Schema::enableForeignKeyConstraints();
    }
};
