<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS reclamations_solde (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  date_reclamation DATE NOT NULL,
  objet TEXT NOT NULL,
  reponse TEXT NULL,
  traite_par BIGINT UNSIGNED NULL,
  mouvement_id BIGINT UNSIGNED NULL,
  statut ENUM('ouverte','traitee','rejetee') NOT NULL DEFAULT 'ouverte',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reclamation_agent_date (matricule, date_reclamation),
  KEY idx_reclamation_statut_date (statut, date_reclamation),
  CONSTRAINT fk_reclamation_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_reclamation_traiteur FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reclamation_mouvement FOREIGN KEY (mouvement_id) REFERENCES mouvements_solde(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_reclamation_objet CHECK (CHAR_LENGTH(TRIM(objet)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('reclamations_solde');
        Schema::enableForeignKeyConstraints();
    }
};
