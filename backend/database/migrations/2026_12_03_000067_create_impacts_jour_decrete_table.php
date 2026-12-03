<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS impacts_jour_decrete (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  jour_ferie_date DATE NOT NULL,
  demande_numero VARCHAR(30) NOT NULL,
  date_fin_avant DATE NOT NULL,
  date_reprise_avant DATE NOT NULL,
  date_fin_apres DATE NOT NULL,
  date_reprise_apres DATE NOT NULL,
  statut ENUM('a_confirmer','confirme','ignore') NOT NULL DEFAULT 'a_confirmer',
  document_rectificatif_id BIGINT UNSIGNED NULL,
  lot_rectificatif_id BIGINT UNSIGNED NULL,
  confirme_par BIGINT UNSIGNED NULL,
  confirme_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_impact_jour_demande (jour_ferie_date, demande_numero),
  KEY idx_impact_demande (demande_numero),
  KEY idx_impact_statut (statut, cree_le),
  CONSTRAINT fk_impact_jour_ferie FOREIGN KEY (jour_ferie_date) REFERENCES jours_feries(date_jour) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_impact_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_impact_document FOREIGN KEY (document_rectificatif_id) REFERENCES documents_generes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_impact_lot FOREIGN KEY (lot_rectificatif_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_impact_confirmateur FOREIGN KEY (confirme_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_impact_dates CHECK (date_fin_apres >= date_fin_avant AND date_reprise_avant > date_fin_avant AND date_reprise_apres > date_fin_apres),
  CONSTRAINT ctrl_impact_confirmation CHECK (statut <> 'confirme' OR (confirme_par IS NOT NULL AND confirme_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('impacts_jour_decrete');
        Schema::enableForeignKeyConstraints();
    }
};
