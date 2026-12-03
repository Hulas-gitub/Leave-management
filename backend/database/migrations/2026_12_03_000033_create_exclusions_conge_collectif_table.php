<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS exclusions_conge_collectif (
  conge_collectif_id BIGINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  motif VARCHAR(255) NULL,
  exclu_par BIGINT UNSIGNED NOT NULL,
  exclu_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (conge_collectif_id, matricule),
  CONSTRAINT fk_exclusion_collectif FOREIGN KEY (conge_collectif_id) REFERENCES conges_collectifs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_exclusion_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_exclusion_auteur FOREIGN KEY (exclu_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('exclusions_conge_collectif');
        Schema::enableForeignKeyConstraints();
    }
};
