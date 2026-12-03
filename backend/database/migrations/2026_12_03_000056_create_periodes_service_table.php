<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS periodes_service (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  type ENUM('service','interruption','suspension_contrat','reprise_anciennete') NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NULL,
  compte_anciennete BOOLEAN NOT NULL DEFAULT TRUE,
  compte_droit_conge BOOLEAN NOT NULL DEFAULT TRUE,
  motif VARCHAR(255) NULL,
  piece_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_periode_service_agent (matricule, date_debut, date_fin),
  CONSTRAINT fk_periode_service_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_periode_service_piece FOREIGN KEY (piece_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_periode_service_dates CHECK (date_fin IS NULL OR date_fin >= date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('periodes_service');
        Schema::enableForeignKeyConstraints();
    }
};
