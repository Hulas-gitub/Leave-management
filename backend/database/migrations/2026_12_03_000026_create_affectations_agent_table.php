<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS affectations_agent (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  unite_code VARCHAR(30) NOT NULL,
  zone_code VARCHAR(20) NULL,
  poste_id BIGINT UNSIGNED NULL,
  poste_libelle VARCHAR(200) NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NULL,
  motif VARCHAR(255) NULL,
  cle_affectation_ouverte VARCHAR(20) GENERATED ALWAYS AS (IF(date_fin IS NULL, matricule, NULL)) VIRTUAL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_affectation_ouverte (cle_affectation_ouverte),
  KEY idx_affectation_agent_dates (matricule, date_debut, date_fin),
  KEY idx_affectation_unite_dates (unite_code, date_debut, date_fin),
  KEY idx_affectation_zone_dates (zone_code, date_debut, date_fin),
  CONSTRAINT fk_affectation_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_affectation_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_affectation_zone FOREIGN KEY (zone_code) REFERENCES zones_affectation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_affectation_poste FOREIGN KEY (poste_id) REFERENCES postes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_affectation_dates CHECK (date_fin IS NULL OR date_fin >= date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('affectations_agent');
        Schema::enableForeignKeyConstraints();
    }
};
