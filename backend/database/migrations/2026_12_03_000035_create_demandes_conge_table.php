<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS demandes_conge (
  numero VARCHAR(30) NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  type_conge_code VARCHAR(30) NOT NULL,
  evenement_permission_id BIGINT UNSIGNED NULL,
  demande_origine_numero VARCHAR(30) NULL,
  date_demande DATE NOT NULL,
  date_reception DATE NULL,
  canal_depot ENUM('saisie_directe','formulaire_papier','scan','import') NOT NULL DEFAULT 'saisie_directe',
  date_debut DATE NOT NULL,
  jours_demandes DECIMAL(6,2) NOT NULL,
  date_fin DATE NOT NULL,
  date_reprise_prevue DATE NOT NULL,
  duree_jours_ouvrables DECIMAL(6,2) NULL,
  duree_jours_calendaires DECIMAL(6,2) NULL,
  date_reprise_reelle DATE NULL,
  date_depart_reel DATE NULL,
  interimaire_matricule VARCHAR(20) NULL,
  contact_pendant_conge VARCHAR(150) NULL,
  motif TEXT NULL,
  date_certificat_medical DATE NULL,
  duree_certificat_jours DECIMAL(6,2) NULL,
  intitule_formation VARCHAR(200) NULL,
  organisme_formation VARCHAR(200) NULL,
  quitte_territoire BOOLEAN NOT NULL DEFAULT FALSE,
  destination VARCHAR(150) NULL,
  jours_approuves DECIMAL(6,2) NULL,
  jours_a_reporter DECIMAL(6,2) NULL,
  statut ENUM('brouillon','incomplet','attente_n1','attente_drh','approuvee','en_cours','reprise_constatee','cloturee','refusee','annulee','interrompue') NOT NULL DEFAULT 'brouillon',
  origine ENUM('saisie','ocr','plan','collectif','import') NOT NULL DEFAULT 'saisie',
  avant_application BOOLEAN NOT NULL DEFAULT FALSE,
  jours_deja_deduits BOOLEAN NULL,
  date_imputation DATE NULL,
  imputee BOOLEAN NOT NULL DEFAULT FALSE,
  solde_avant DECIMAL(7,2) NULL,
  solde_apres DECIMAL(7,2) NULL,
  calcul_fige JSON NULL,
  ligne_plan_id BIGINT UNSIGNED NULL,
  conge_collectif_id BIGINT UNSIGNED NULL,
  date_interruption DATE NULL,
  jours_restitues DECIMAL(6,2) NULL,
  motif_fin_anticipee TEXT NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (numero),
  KEY idx_demande_agent_statut_date (matricule, statut, date_debut),
  KEY idx_demande_statut_date (statut, date_debut, date_fin),
  KEY idx_demande_type_date (type_conge_code, date_debut, date_fin),
  KEY idx_demande_createur_date (cree_par, cree_le),
  KEY idx_demande_interimaire_date (interimaire_matricule, date_debut, date_fin),
  KEY idx_demande_imputation (imputee, date_debut, statut),
  CONSTRAINT fk_demande_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_demande_type FOREIGN KEY (type_conge_code) REFERENCES types_conge(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_demande_evenement_permission FOREIGN KEY (evenement_permission_id) REFERENCES evenements_permission(id) ON DELETE RESTRICT,
  CONSTRAINT fk_demande_origine FOREIGN KEY (demande_origine_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_demande_interimaire FOREIGN KEY (interimaire_matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_demande_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_demande_numero CHECK (CHAR_LENGTH(TRIM(numero)) > 0),
  CONSTRAINT ctrl_demande_jours CHECK (jours_demandes > 0),
  CONSTRAINT ctrl_demande_dates CHECK (date_fin >= date_debut AND date_reprise_prevue > date_fin),
  CONSTRAINT ctrl_demande_certificat CHECK (duree_certificat_jours IS NULL OR duree_certificat_jours > 0),
  CONSTRAINT ctrl_demande_destination CHECK (quitte_territoire = FALSE OR (destination IS NOT NULL AND CHAR_LENGTH(TRIM(destination)) > 0)),
  CONSTRAINT ctrl_demande_jours_approuves CHECK (jours_approuves IS NULL OR (jours_approuves >= 0 AND jours_approuves <= jours_demandes)),
  CONSTRAINT ctrl_demande_jours_a_reporter CHECK (jours_a_reporter IS NULL OR jours_a_reporter >= 0),
  CONSTRAINT ctrl_demande_jours_restitues CHECK (jours_restitues IS NULL OR jours_restitues >= 0),
  CONSTRAINT ctrl_demande_duree CHECK ((duree_jours_ouvrables IS NULL OR duree_jours_ouvrables >= 0) AND (duree_jours_calendaires IS NULL OR duree_jours_calendaires >= 0)),
  CONSTRAINT ctrl_demande_imputation CHECK (imputee = FALSE OR date_imputation IS NOT NULL),
  CONSTRAINT ctrl_demande_fin_anticipee CHECK (
    (statut NOT IN ('annulee','interrompue') OR (motif_fin_anticipee IS NOT NULL AND CHAR_LENGTH(TRIM(motif_fin_anticipee)) > 0))
    AND (statut <> 'interrompue' OR date_interruption IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('demandes_conge');
        Schema::enableForeignKeyConstraints();
    }
};
