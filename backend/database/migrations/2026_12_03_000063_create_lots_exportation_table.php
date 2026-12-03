<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS lots_exportation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero VARCHAR(30) NOT NULL,
  periode CHAR(7) NOT NULL,
  type_exportation ENUM('conges_annuels','conges_sans_solde','conges_maladie','conges_maternite','permissions_formation','agents_sortants','rappels_interruptions') NOT NULL,
  version ENUM('initiale','rectificative') NOT NULL DEFAULT 'initiale',
  lot_origine_id BIGINT UNSIGNED NULL,
  gabarit_id BIGINT UNSIGNED NOT NULL,
  tableau_id BIGINT UNSIGNED NOT NULL,
  statut ENUM('brouillon','valide','telecharge','traite','retour_recu') NOT NULL DEFAULT 'brouillon',
  empreinte CHAR(64) NULL,
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  telecharge_par BIGINT UNSIGNED NULL,
  telecharge_le DATETIME NULL,
  traite_par BIGINT UNSIGNED NULL,
  traite_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_lot_numero (numero),
  KEY idx_lot_periode_type (periode, type_exportation, version),
  KEY idx_lot_statut_periode (statut, periode),
  CONSTRAINT fk_lot_origine FOREIGN KEY (lot_origine_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_gabarit FOREIGN KEY (gabarit_id) REFERENCES gabarits_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_tableau FOREIGN KEY (tableau_id) REFERENCES tableaux_mensuels(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_telechargeur FOREIGN KEY (telecharge_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_traiteur FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_lot_periode CHECK (periode REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$'),
  CONSTRAINT ctrl_lot_verrouillage CHECK (statut = 'brouillon' OR (empreinte IS NOT NULL AND valide_par IS NOT NULL AND valide_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lots_exportation');
        Schema::enableForeignKeyConstraints();
    }
};
