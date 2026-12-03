<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS lignes_exportation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lot_id BIGINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  demande_numero VARCHAR(30) NULL,
  sortie_id BIGINT UNSIGNED NULL,
  type_conge VARCHAR(100) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  signalee BOOLEAN NOT NULL DEFAULT FALSE,
  motif_signalement VARCHAR(200) NULL,
  signalee_par BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ligne_exportation_lot (lot_id, id),
  KEY idx_ligne_exportation_agent (matricule, date_debut),
  KEY idx_ligne_exportation_signalee (lot_id, signalee),
  CONSTRAINT fk_ligne_exportation_lot FOREIGN KEY (lot_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_exportation_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ligne_exportation_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ligne_exportation_sortie FOREIGN KEY (sortie_id) REFERENCES sorties_agent(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_exportation_signale_par FOREIGN KEY (signalee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_ligne_exportation_dates CHECK (date_fin >= date_debut AND jours >= 0),
  CONSTRAINT ctrl_ligne_exportation_signalement CHECK (signalee = FALSE OR (motif_signalement IS NOT NULL AND signalee_par IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lignes_exportation');
        Schema::enableForeignKeyConstraints();
    }
};
