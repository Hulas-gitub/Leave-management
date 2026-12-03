<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS soldes_annuels (
  matricule VARCHAR(20) NOT NULL,
  annee SMALLINT UNSIGNED NOT NULL,
  reporte_entrant DECIMAL(6,2) NOT NULL DEFAULT 0,
  acquis DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_anciennete DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_enfants DECIMAL(6,2) NOT NULL DEFAULT 0,
  consomme DECIMAL(6,2) NOT NULL DEFAULT 0,
  reserve DECIMAL(6,2) NOT NULL DEFAULT 0,
  expire DECIMAL(6,2) NOT NULL DEFAULT 0,
  fiabilite ENUM('confirme','estime','a_verifier') NOT NULL DEFAULT 'a_verifier',
  source ENUM('calcul','import','correction') NOT NULL DEFAULT 'import',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (matricule, annee),
  KEY idx_solde_annee_fiabilite (annee, fiabilite),
  KEY idx_solde_fiabilite_annee (fiabilite, annee, matricule),
  CONSTRAINT fk_solde_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_solde_valeurs CHECK (reporte_entrant >= 0 AND acquis >= 0 AND jours_anciennete >= 0 AND jours_enfants >= 0 AND consomme >= 0 AND reserve >= 0 AND expire >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('soldes_annuels');
        Schema::enableForeignKeyConstraints();
    }
};
