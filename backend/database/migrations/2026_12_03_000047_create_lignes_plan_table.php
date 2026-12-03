<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS lignes_plan (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_id BIGINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  type_conge_code VARCHAR(30) NOT NULL,
  statut ENUM('prevue','confirmee','realisee','replanifiee','annulee') NOT NULL DEFAULT 'prevue',
  demande_numero VARCHAR(30) NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ligne_plan_plan_dates (plan_id, date_debut, date_fin),
  KEY idx_ligne_plan_agent_dates (matricule, date_debut, date_fin),
  KEY idx_ligne_plan_statut (statut, date_debut),
  CONSTRAINT fk_ligne_plan_plan FOREIGN KEY (plan_id) REFERENCES plans_conges(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_plan_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ligne_plan_type FOREIGN KEY (type_conge_code) REFERENCES types_conge(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_ligne_plan_dates CHECK (date_fin >= date_debut AND jours > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lignes_plan');
        Schema::enableForeignKeyConstraints();
    }
};
