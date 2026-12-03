<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS agents (
  matricule VARCHAR(20) NOT NULL,
  civilite ENUM('Monsieur','Madame') NULL,
  nom VARCHAR(100) NOT NULL,
  prenoms VARCHAR(150) NOT NULL DEFAULT '',
  date_naissance DATE NULL,
  sexe ENUM('M','F') NULL,
  date_embauche DATE NULL,
  date_anciennete_reconnue DATE NULL,
  date_ouverture_droit DATE GENERATED ALWAYS AS (DATE_ADD(date_embauche, INTERVAL 12 MONTH)) STORED,
  poste_id BIGINT UNSIGNED NULL,
  poste_libelle VARCHAR(200) NULL,
  unite_code VARCHAR(30) NOT NULL,
  zone_code VARCHAR(20) NULL,
  categorie_id BIGINT UNSIGNED NULL,
  statut ENUM('actif','suspendu','sortie_programmee','sorti') NOT NULL DEFAULT 'actif',
  dossier_incomplet BOOLEAN NOT NULL DEFAULT FALSE,
  champs_manquants JSON NULL,
  type_contrat_code VARCHAR(20) NULL,
  date_fin_contrat DATE NULL,
  date_retraite_prevue DATE NULL,
  jamais_pris_conge BOOLEAN NOT NULL DEFAULT FALSE,
  date_derniere_reprise_ouverture DATE NULL,
  jours_restants_ouverture DECIMAL(6,2) NULL,
  date_sortie DATE NULL,
  motif_sortie VARCHAR(40) NULL,
  telephone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  matricule_paie VARCHAR(20) NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (matricule),
  UNIQUE KEY uniq_agent_matricule_paie (matricule_paie),
  KEY idx_agent_unite_statut (unite_code, statut, supprime),
  KEY idx_agent_zone_statut (zone_code, statut),
  KEY idx_agent_categorie_statut (categorie_id, statut),
  KEY idx_agent_embauche (date_embauche),
  KEY idx_agent_retraite (date_retraite_prevue, statut),
  KEY idx_agent_sortie (date_sortie, statut),
  KEY idx_agent_dossier_incomplet (dossier_incomplet, statut),
  FULLTEXT KEY ft_agent_recherche (matricule, nom, prenoms),
  CONSTRAINT fk_agent_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_agent_zone FOREIGN KEY (zone_code) REFERENCES zones_affectation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_agent_categorie FOREIGN KEY (categorie_id) REFERENCES categories_personnel(id) ON DELETE RESTRICT,
  CONSTRAINT fk_agent_poste FOREIGN KEY (poste_id) REFERENCES postes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_agent_type_contrat FOREIGN KEY (type_contrat_code) REFERENCES types_contrat(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_agent_matricule CHECK (CHAR_LENGTH(TRIM(matricule)) > 0 AND matricule = TRIM(matricule)),
  CONSTRAINT ctrl_agent_nom CHECK (CHAR_LENGTH(TRIM(nom)) > 0),
  CONSTRAINT ctrl_agent_civilite_sexe CHECK ((civilite = 'Monsieur' AND sexe = 'M') OR (civilite = 'Madame' AND sexe = 'F') OR (civilite IS NULL AND sexe IS NULL AND dossier_incomplet = TRUE)),
  CONSTRAINT ctrl_agent_embauche CHECK (date_embauche IS NOT NULL OR dossier_incomplet = TRUE),
  CONSTRAINT ctrl_agent_naissance CHECK (date_naissance IS NOT NULL OR dossier_incomplet = TRUE),
  CONSTRAINT ctrl_agent_categorie CHECK (categorie_id IS NOT NULL OR dossier_incomplet = TRUE),
  CONSTRAINT ctrl_agent_dates CHECK ((date_fin_contrat IS NULL OR date_embauche IS NULL OR date_fin_contrat >= date_embauche) AND (date_sortie IS NULL OR date_embauche IS NULL OR date_sortie >= date_embauche)),
  CONSTRAINT ctrl_agent_solde_ouverture CHECK (jours_restants_ouverture IS NULL OR jours_restants_ouverture >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('agents');
        Schema::enableForeignKeyConstraints();
    }
};
