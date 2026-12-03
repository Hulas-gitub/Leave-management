<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS anomalies_donnees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  importation_id BIGINT UNSIGNED NULL,
  numero_ligne INT UNSIGNED NULL,
  matricule VARCHAR(20) NULL,
  champ VARCHAR(60) NOT NULL,
  valeur_brute VARCHAR(255) NULL,
  code_anomalie VARCHAR(50) NOT NULL,
  gravite ENUM('bloquante','a_corriger','info') NOT NULL DEFAULT 'a_corriger',
  statut ENUM('ouverte','corrigee','ignoree') NOT NULL DEFAULT 'ouverte',
  commentaire VARCHAR(255) NULL,
  traite_par BIGINT UNSIGNED NULL,
  traite_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_anomalie_statut (statut, gravite, code_anomalie),
  KEY idx_anomalie_matricule (matricule),
  KEY idx_anomalie_importation (importation_id, numero_ligne),
  CONSTRAINT fk_anomalie_importation FOREIGN KEY (importation_id) REFERENCES importations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_anomalie_traiteur FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('anomalies_donnees');
        Schema::enableForeignKeyConstraints();
    }
};
