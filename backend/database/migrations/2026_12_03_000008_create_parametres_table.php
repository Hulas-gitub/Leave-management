<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS parametres (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cle VARCHAR(100) NOT NULL,
  valeur JSON NOT NULL,
  portee_unite_code VARCHAR(30) NULL,
  portee_categorie_id BIGINT UNSIGNED NULL,
  date_effet DATE NOT NULL,
  statut ENUM('en_attente','valide') NOT NULL DEFAULT 'en_attente',
  cree_par BIGINT UNSIGNED NULL,
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  cle_portee_unite VARCHAR(30) GENERATED ALWAYS AS (IFNULL(portee_unite_code, '')) VIRTUAL,
  cle_portee_categorie BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(portee_categorie_id, 0)) STORED,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_parametre_version (cle, date_effet, cle_portee_unite, cle_portee_categorie),
  KEY idx_parametre_recherche (cle, statut, date_effet),
  CONSTRAINT fk_parametre_unite FOREIGN KEY (portee_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_parametre_categorie FOREIGN KEY (portee_categorie_id) REFERENCES categories_personnel(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_parametre_portee CHECK (portee_unite_code IS NULL OR portee_categorie_id IS NULL),
  CONSTRAINT ctrl_parametre_validation CHECK ((statut = 'en_attente' AND valide_par IS NULL AND valide_le IS NULL) OR (statut = 'valide' AND valide_par IS NOT NULL AND valide_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('parametres');
        Schema::enableForeignKeyConstraints();
    }
};
