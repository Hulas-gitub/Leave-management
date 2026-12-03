<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS importations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type ENUM('personnel','soldes','conges_en_cours','historique','mise_a_jour') NOT NULL,
  mode ENUM('strict','tolerant') NOT NULL DEFAULT 'tolerant',
  fichier VARCHAR(255) NOT NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lignes_lues INT UNSIGNED NOT NULL DEFAULT 0,
  lignes_valides INT UNSIGNED NOT NULL DEFAULT 0,
  lignes_anomalie INT UNSIGNED NOT NULL DEFAULT 0,
  lignes_rejetees INT UNSIGNED NOT NULL DEFAULT 0,
  statut ENUM('controle','applique','annule') NOT NULL DEFAULT 'controle',
  applique_par BIGINT UNSIGNED NULL,
  applique_le DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_importation_type_statut_date (type, statut, cree_le),
  KEY idx_importation_createur_date (cree_par, cree_le),
  CONSTRAINT fk_importation_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_importation_appliqueur FOREIGN KEY (applique_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_importation_comptage CHECK (lignes_valides + lignes_anomalie + lignes_rejetees <= lignes_lues),
  CONSTRAINT ctrl_importation_application CHECK ((statut <> 'applique') OR (applique_par IS NOT NULL AND applique_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('importations');
        Schema::enableForeignKeyConstraints();
    }
};
