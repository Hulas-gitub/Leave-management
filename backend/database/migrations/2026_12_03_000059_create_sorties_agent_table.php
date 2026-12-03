<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS sorties_agent (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  date_sortie DATE NOT NULL,
  piece_justificative_id BIGINT UNSIGNED NULL,
  motif VARCHAR(40) NOT NULL,
  annees_service SMALLINT UNSIGNED NOT NULL,
  mois_service TINYINT UNSIGNED NOT NULL,
  jours_service TINYINT UNSIGNED NOT NULL,
  jours_acquis DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_pris DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_en_cours DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_reserves_annules DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_a_indemniser DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_a_retenir DECIMAL(6,2) NOT NULL DEFAULT 0,
  statut ENUM('brouillon','vise','valide','rectifiee') NOT NULL DEFAULT 'brouillon',
  vise_par BIGINT UNSIGNED NULL,
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  regles_figees JSON NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sortie_agent_date (matricule, date_sortie),
  KEY idx_sortie_statut_date (statut, date_sortie),
  CONSTRAINT fk_sortie_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_sortie_viseur FOREIGN KEY (vise_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sortie_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_sortie_mois CHECK (mois_service <= 11),
  CONSTRAINT ctrl_sortie_jours_service CHECK (jours_service <= 31),
  CONSTRAINT ctrl_sortie_non_negatif CHECK (jours_acquis >= 0 AND jours_pris >= 0 AND jours_en_cours >= 0 AND jours_reserves_annules >= 0 AND jours_a_indemniser >= 0 AND jours_a_retenir >= 0),
  CONSTRAINT ctrl_sortie_sens_unique CHECK (jours_a_indemniser = 0 OR jours_a_retenir = 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('sorties_agent');
        Schema::enableForeignKeyConstraints();
    }
};
