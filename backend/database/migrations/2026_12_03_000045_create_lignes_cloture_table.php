<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS lignes_cloture (
  annee SMALLINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  solde_avant DECIMAL(7,2) NOT NULL,
  jours_reportes DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_expires DECIMAL(6,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (annee, matricule),
  KEY idx_ligne_cloture_agent (matricule, annee),
  CONSTRAINT fk_ligne_cloture_cloture FOREIGN KEY (annee) REFERENCES clotures_annuelles(annee) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_cloture_solde FOREIGN KEY (matricule, annee) REFERENCES soldes_annuels(matricule, annee) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_ligne_cloture_valeurs CHECK (jours_reportes >= 0 AND jours_expires >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lignes_cloture');
        Schema::enableForeignKeyConstraints();
    }
};
