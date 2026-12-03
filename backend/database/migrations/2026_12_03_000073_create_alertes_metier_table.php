<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS alertes_metier (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type VARCHAR(50) NOT NULL,
  gravite ENUM('info','attention','critique') NOT NULL DEFAULT 'attention',
  matricule VARCHAR(20) NULL,
  demande_numero VARCHAR(30) NULL,
  unite_code VARCHAR(30) NULL,
  message VARCHAR(255) NOT NULL,
  statut ENUM('ouverte','en_cours','traitee','ignoree') NOT NULL DEFAULT 'ouverte',
  assignee_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  traitee_le DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_alerte_statut_type (statut, type, gravite),
  KEY idx_alerte_agent (matricule, statut),
  KEY idx_alerte_demande (demande_numero),
  KEY idx_alerte_unite (unite_code, statut),
  CONSTRAINT fk_alerte_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_alerte_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_alerte_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_alerte_assignee FOREIGN KEY (assignee_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('alertes_metier');
        Schema::enableForeignKeyConstraints();
    }
};
