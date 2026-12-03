<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS responsables_unite (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  unite_code VARCHAR(30) NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_responsable_unite_dates (unite_code, date_debut, date_fin),
  KEY idx_responsable_agent_dates (matricule, date_debut, date_fin),
  CONSTRAINT fk_responsable_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_responsable_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_responsable_dates CHECK (date_fin IS NULL OR date_fin >= date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('responsables_unite');
        Schema::enableForeignKeyConstraints();
    }
};
