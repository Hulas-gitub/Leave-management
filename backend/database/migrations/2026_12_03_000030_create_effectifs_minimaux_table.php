<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS effectifs_minimaux (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  unite_code VARCHAR(30) NOT NULL,
  seuil DECIMAL(7,2) NOT NULL,
  unite_seuil ENUM('nombre','pourcentage') NOT NULL,
  mode ENUM('alerte','blocage') NOT NULL,
  date_effet DATE NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_effectif_unite_effet (unite_code, date_effet),
  KEY idx_effectif_actif_date (actif, date_effet),
  CONSTRAINT fk_effectif_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_effectif_seuil CHECK (seuil > 0 AND (unite_seuil <> 'pourcentage' OR seuil <= 100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('effectifs_minimaux');
        Schema::enableForeignKeyConstraints();
    }
};
