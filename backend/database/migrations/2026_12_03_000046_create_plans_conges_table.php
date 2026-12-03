<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS plans_conges (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(150) NOT NULL,
  nature ENUM('version','scenario') NOT NULL,
  plan_parent_id BIGINT UNSIGNED NULL,
  perimetre JSON NOT NULL,
  empreinte_perimetre VARCHAR(64) NOT NULL,
  horizon_debut SMALLINT UNSIGNED NOT NULL,
  horizon_annees SMALLINT UNSIGNED NOT NULL,
  statut ENUM('brouillon','soumis','valide','archive') NOT NULL DEFAULT 'brouillon',
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  cle_perimetre_actif VARCHAR(64) GENERATED ALWAYS AS (IF(statut = 'valide' AND nature = 'version', empreinte_perimetre, NULL)) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_plan_scope_valide (cle_perimetre_actif),
  KEY idx_plan_statut_horizon (statut, horizon_debut, horizon_annees),
  KEY idx_plan_parent (plan_parent_id),
  CONSTRAINT fk_plan_parent FOREIGN KEY (plan_parent_id) REFERENCES plans_conges(id) ON DELETE RESTRICT,
  CONSTRAINT fk_plan_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_plan_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_plan_horizon CHECK (horizon_annees >= 1),
  CONSTRAINT ctrl_plan_validation CHECK ((statut <> 'valide') OR (valide_par IS NOT NULL AND valide_le IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('plans_conges');
        Schema::enableForeignKeyConstraints();
    }
};
