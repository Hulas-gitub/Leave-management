<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS mouvements_solde (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  annee SMALLINT UNSIGNED NOT NULL,
  ordre INT UNSIGNED NOT NULL DEFAULT 0,
  date_effet DATE NOT NULL,
  nature ENUM('credit_mensuel','majoration_anciennete','majoration_enfants','conge_pris','reservation','liberation','restitution','correction','report','expiration','cloture','sortie','import','regularisation_ouverture') NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  solde_apres DECIMAL(7,2) NOT NULL DEFAULT 0,
  mois_acquisition VARCHAR(7) NULL,
  justification TEXT NULL,
  demande_numero VARCHAR(30) NULL,
  auteur_id BIGINT UNSIGNED NULL,
  valide_par BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cle_unicite VARCHAR(64) GENERATED ALWAYS AS (
    CASE nature
      WHEN 'credit_mensuel' THEN CONCAT('M|', matricule, '|', IFNULL(mois_acquisition, ''))
      WHEN 'majoration_anciennete' THEN CONCAT('A|', matricule, '|', annee)
      WHEN 'majoration_enfants' THEN CONCAT('E|', matricule, '|', annee)
      ELSE NULL
    END) VIRTUAL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_mouvement_ordre (matricule, annee, ordre),
  UNIQUE KEY uniq_mouvement_acquisition (cle_unicite),
  KEY idx_mouvement_agent_annee_date (matricule, annee, date_effet, id),
  KEY idx_mouvement_date_effet (date_effet, matricule),
  KEY idx_mouvement_demande (demande_numero, nature),
  KEY idx_mouvement_auteur_date (auteur_id, cree_le),
  CONSTRAINT fk_mouvement_solde_annee FOREIGN KEY (matricule, annee) REFERENCES soldes_annuels(matricule, annee) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_mouvement_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_mouvement_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_mouvement_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_mouvement_credit_mois CHECK (nature <> 'credit_mensuel' OR mois_acquisition REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$'),
  CONSTRAINT ctrl_mouvement_correction CHECK (nature <> 'correction' OR (justification IS NOT NULL AND CHAR_LENGTH(TRIM(justification)) > 0 AND valide_par IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('mouvements_solde');
        Schema::enableForeignKeyConstraints();
    }
};
