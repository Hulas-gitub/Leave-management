<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS derogations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  motif TEXT NOT NULL,
  piece_id BIGINT UNSIGNED NULL,
  accordee BOOLEAN NOT NULL,
  accordee_par BIGINT UNSIGNED NOT NULL,
  decidee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_derogation_demande_date (demande_numero, decidee_le),
  CONSTRAINT fk_derogation_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_derogation_auteur FOREIGN KEY (accordee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_derogation_motif CHECK (CHAR_LENGTH(TRIM(motif)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('derogations');
        Schema::enableForeignKeyConstraints();
    }
};
