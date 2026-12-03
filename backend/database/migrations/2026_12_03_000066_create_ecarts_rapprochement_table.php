<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS ecarts_rapprochement (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lot_id BIGINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  jours_drh DECIMAL(6,2) NULL,
  jours_paie DECIMAL(6,2) NULL,
  cause ENUM('non_traite','jours_differents','rejete','signale') NOT NULL,
  traitement ENUM('ouvert','explique','corrige') NOT NULL DEFAULT 'ouvert',
  commentaire TEXT NULL,
  traite_par BIGINT UNSIGNED NULL,
  traite_le DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_rapprochement_lot_traitement (lot_id, traitement),
  KEY idx_rapprochement_agent (matricule, lot_id),
  CONSTRAINT fk_rapprochement_lot FOREIGN KEY (lot_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_rapprochement_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_rapprochement_traiteur FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('ecarts_rapprochement');
        Schema::enableForeignKeyConstraints();
    }
};
