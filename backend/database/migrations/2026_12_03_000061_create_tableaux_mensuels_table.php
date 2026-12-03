<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS tableaux_mensuels (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  annee SMALLINT UNSIGNED NOT NULL,
  mois TINYINT UNSIGNED NOT NULL,
  type_conge_code VARCHAR(30) NOT NULL,
  statut ENUM('preparation','controle','valide','transmis') NOT NULL DEFAULT 'preparation',
  vise_par BIGINT UNSIGNED NULL,
  valide_par BIGINT UNSIGNED NULL,
  date_validation DATETIME NULL,
  lot_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tableau_mois_type (annee, mois, type_conge_code),
  KEY idx_tableau_statut_mois (statut, annee, mois),
  CONSTRAINT fk_tableau_type FOREIGN KEY (type_conge_code) REFERENCES types_conge(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_tableau_viseur FOREIGN KEY (vise_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tableau_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_tableau_mois CHECK (mois BETWEEN 1 AND 12),
  CONSTRAINT ctrl_tableau_validation CHECK (statut NOT IN ('valide','transmis') OR (valide_par IS NOT NULL AND date_validation IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('tableaux_mensuels');
        Schema::enableForeignKeyConstraints();
    }
};
