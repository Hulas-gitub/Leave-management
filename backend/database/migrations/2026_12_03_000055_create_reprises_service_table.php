<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS reprises_service (
  demande_numero VARCHAR(30) NOT NULL,
  date_reprise_prevue DATE NOT NULL,
  date_reprise_reelle DATE NULL,
  retard_jours INT GENERATED ALWAYS AS (GREATEST(DATEDIFF(date_reprise_reelle, date_reprise_prevue), 0)) VIRTUAL,
  statut ENUM('attendue','confirmee','en_retard','absence_non_justifiee') NOT NULL DEFAULT 'attendue',
  confirmee_par BIGINT UNSIGNED NULL,
  confirmee_le DATETIME NULL,
  certificat_reprise_id BIGINT UNSIGNED NULL,
  nb_relances SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  derniere_relance_le DATETIME NULL,
  commentaire VARCHAR(255) NULL,
  PRIMARY KEY (demande_numero),
  KEY idx_reprise_statut_date (statut, date_reprise_prevue),
  CONSTRAINT fk_reprise_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_reprise_confirmateur FOREIGN KEY (confirmee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reprise_certificat FOREIGN KEY (certificat_reprise_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_reprise_confirmation CHECK (statut <> 'confirmee' OR (date_reprise_reelle IS NOT NULL AND confirmee_par IS NOT NULL AND confirmee_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('reprises_service');
        Schema::enableForeignKeyConstraints();
    }
};
