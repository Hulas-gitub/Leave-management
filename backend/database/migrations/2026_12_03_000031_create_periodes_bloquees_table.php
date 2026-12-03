<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS periodes_bloquees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  perimetre_unite_code VARCHAR(30) NULL,
  motif VARCHAR(255) NOT NULL,
  mode ENUM('alerte','blocage') NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_periode_bloquee_dates (date_debut, date_fin, actif),
  KEY idx_periode_bloquee_unite (perimetre_unite_code, date_debut, date_fin),
  CONSTRAINT fk_periode_bloquee_unite FOREIGN KEY (perimetre_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_periode_bloquee_auteur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_periode_bloquee_dates CHECK (date_fin >= date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('periodes_bloquees');
        Schema::enableForeignKeyConstraints();
    }
};
