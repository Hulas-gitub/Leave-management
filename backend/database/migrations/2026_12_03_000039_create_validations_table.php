<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS validations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  etape ENUM('niveau1','approbation') NOT NULL,
  decision ENUM('valide','approuve','refuse','renvoie') NOT NULL,
  motif TEXT NULL,
  auteur_id BIGINT UNSIGNED NOT NULL,
  par_delegation_de BIGINT UNSIGNED NULL,
  lot_validation_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_validation_demande_date (demande_numero, cree_le),
  KEY idx_validation_auteur_date (auteur_id, cree_le),
  KEY idx_validation_lot (lot_validation_id),
  CONSTRAINT fk_validation_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_validation_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_validation_delegant FOREIGN KEY (par_delegation_de) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_validation_lot FOREIGN KEY (lot_validation_id) REFERENCES lots_validation(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_validation_refus_motif CHECK (decision <> 'refuse' OR (motif IS NOT NULL AND CHAR_LENGTH(TRIM(motif)) > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('validations');
        Schema::enableForeignKeyConstraints();
    }
};
