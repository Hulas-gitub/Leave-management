<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS traitements_mensuels (
  annee SMALLINT UNSIGNED NOT NULL,
  mois TINYINT UNSIGNED NOT NULL,
  statut ENUM('en_cours','termine','echec') NOT NULL DEFAULT 'en_cours',
  nb_agents INT UNSIGNED NOT NULL DEFAULT 0,
  nb_credits INT UNSIGNED NOT NULL DEFAULT 0,
  debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fin DATETIME NULL,
  erreur TEXT NULL,
  PRIMARY KEY (annee, mois),
  CONSTRAINT ctrl_traitement_mois CHECK (mois BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('traitements_mensuels');
        Schema::enableForeignKeyConstraints();
    }
};
