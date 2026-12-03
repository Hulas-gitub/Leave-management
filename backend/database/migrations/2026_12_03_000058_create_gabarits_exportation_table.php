<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS gabarits_exportation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(150) NOT NULL,
  type_exportation ENUM('conges_annuels','conges_sans_solde','conges_maladie','conges_maternite','permissions_formation','agents_sortants','rappels_interruptions') NOT NULL,
  colonnes JSON NOT NULL,
  format_date VARCHAR(30) NOT NULL,
  separateur VARCHAR(5) NOT NULL,
  encodage VARCHAR(30) NOT NULL DEFAULT 'UTF-8',
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_gabarit_nom_type (nom, type_exportation),
  KEY idx_gabarit_actif (type_exportation, actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('gabarits_exportation');
        Schema::enableForeignKeyConstraints();
    }
};
