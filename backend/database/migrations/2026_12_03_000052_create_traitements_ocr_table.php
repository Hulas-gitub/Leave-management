<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS traitements_ocr (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  piece_id BIGINT UNSIGNED NOT NULL,
  statut ENUM('en_attente','en_cours','termine','echec') NOT NULL DEFAULT 'en_attente',
  champs_extraits JSON NULL,
  confiances JSON NULL,
  matricule_propose VARCHAR(20) NULL,
  demande_numero_propose VARCHAR(30) NULL,
  tentatives TINYINT UNSIGNED NOT NULL DEFAULT 0,
  erreur VARCHAR(255) NULL,
  debut DATETIME NULL,
  fin DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ocr_statut (statut, cree_le),
  KEY idx_ocr_piece (piece_id),
  CONSTRAINT fk_ocr_piece FOREIGN KEY (piece_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ocr_agent FOREIGN KEY (matricule_propose) REFERENCES agents(matricule) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_ocr_demande FOREIGN KEY (demande_numero_propose) REFERENCES demandes_conge(numero) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('traitements_ocr');
        Schema::enableForeignKeyConstraints();
    }
};
