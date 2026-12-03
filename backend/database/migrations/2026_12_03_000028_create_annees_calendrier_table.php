<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS annees_calendrier (
  annee SMALLINT UNSIGNED NOT NULL,
  statut ENUM('provisoire','confirme') NOT NULL DEFAULT 'provisoire',
  confirme_par BIGINT UNSIGNED NULL,
  confirme_le DATETIME NULL,
  note VARCHAR(255) NULL,
  PRIMARY KEY (annee),
  CONSTRAINT fk_annee_calendrier_confirmateur FOREIGN KEY (confirme_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_annee_calendrier_confirmation CHECK (statut = 'provisoire' OR (confirme_par IS NOT NULL AND confirme_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('annees_calendrier');
        Schema::enableForeignKeyConstraints();
    }
};
