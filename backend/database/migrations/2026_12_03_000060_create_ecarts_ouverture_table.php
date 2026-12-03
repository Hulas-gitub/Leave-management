<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS ecarts_ouverture (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  annee SMALLINT UNSIGNED NOT NULL,
  solde_declare DECIMAL(6,2) NOT NULL,
  solde_calcule DECIMAL(6,2) NOT NULL,
  ecart DECIMAL(7,2) NOT NULL,
  decision ENUM('retenir_declare','retenir_calcul','a_verifier') NOT NULL DEFAULT 'a_verifier',
  motif TEXT NULL,
  arbitre_par BIGINT UNSIGNED NULL,
  arbitre_le DATE NULL,
  importation_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_ecart_ouverture_agent_annee (matricule, annee),
  KEY idx_ecart_ouverture_decision (decision, annee),
  CONSTRAINT fk_ecart_ouverture_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ecart_ouverture_arbitre FOREIGN KEY (arbitre_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('ecarts_ouverture');
        Schema::enableForeignKeyConstraints();
    }
};
