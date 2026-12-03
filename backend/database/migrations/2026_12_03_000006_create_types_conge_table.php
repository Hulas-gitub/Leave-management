<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS types_conge (
  code VARCHAR(30) NOT NULL,
  libelle VARCHAR(100) NOT NULL,
  decompte ENUM('ouvrables','calendaires','autre') NOT NULL,
  deduit_du_solde BOOLEAN NOT NULL DEFAULT FALSE,
  effet_acquisition ENUM('maintient','suspend') NOT NULL,
  plafond_maintien_acquisition_jours DECIMAL(6,2) NULL,
  pieces_obligatoires JSON NULL,
  code_paie VARCHAR(30) NULL,
  duree_max_jours DECIMAL(6,2) NULL,
  preavis_jours SMALLINT UNSIGNED NULL,
  fractionnable BOOLEAN NOT NULL DEFAULT FALSE,
  couleur_calendrier CHAR(7) NULL,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (code),
  KEY idx_type_conge_actif (actif, deduit_du_solde),
  CONSTRAINT ctrl_type_conge_code CHECK (CHAR_LENGTH(TRIM(code)) > 0),
  CONSTRAINT ctrl_type_conge_plafond CHECK (plafond_maintien_acquisition_jours IS NULL OR plafond_maintien_acquisition_jours >= 0),
  CONSTRAINT ctrl_type_conge_duree_max CHECK (duree_max_jours IS NULL OR duree_max_jours > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('types_conge');
        Schema::enableForeignKeyConstraints();
    }
};
