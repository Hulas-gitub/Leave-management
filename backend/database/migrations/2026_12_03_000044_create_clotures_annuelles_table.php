<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS clotures_annuelles (
  annee SMALLINT UNSIGNED NOT NULL,
  statut ENUM('ouverte','simulee','cloturee') NOT NULL DEFAULT 'ouverte',
  nb_agents INT UNSIGNED NOT NULL DEFAULT 0,
  total_reporte DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_expire DECIMAL(10,2) NOT NULL DEFAULT 0,
  parametres_figes JSON NULL,
  cloturee_par BIGINT UNSIGNED NULL,
  cloturee_le DATETIME NULL,
  PRIMARY KEY (annee),
  CONSTRAINT fk_cloture_auteur FOREIGN KEY (cloturee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_cloture_validation CHECK (statut <> 'cloturee' OR (cloturee_par IS NOT NULL AND cloturee_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('clotures_annuelles');
        Schema::enableForeignKeyConstraints();
    }
};
