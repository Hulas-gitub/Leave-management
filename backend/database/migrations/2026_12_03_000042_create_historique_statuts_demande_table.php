<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS historique_statuts_demande (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  statut_avant VARCHAR(30) NULL,
  statut_apres VARCHAR(30) NOT NULL,
  motif VARCHAR(255) NULL,
  auteur_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_historique_demande_date (demande_numero, cree_le),
  CONSTRAINT fk_historique_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_historique_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('historique_statuts_demande');
        Schema::enableForeignKeyConstraints();
    }
};
