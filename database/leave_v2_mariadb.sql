-- LEAVE : base de données de l'application de gestion des congés (base « leave »). VERSION 2.
-- Cible : MySQL 8.0.16 ou plus (contraintes CHECK appliquées), InnoDB, utf8mb4. Testé sur MySQL 8.0.
-- ATTENTION : LEAVE est un mot réservé de MySQL. Le nom de la base doit toujours être écrit entre accents graves : `leave`.
-- Script de création initiale à exécuter une seule fois sur une base vide (les migrations viendront plus tard) ; ce n'est pas une migration Laravel.
-- Il ne connecte pas le frontend et n'importe aucune donnée du classeur.
-- Les déclencheurs en fin de fichier utilisent DELIMITER : exécuter avec le client mysql ou phpMyAdmin (importation de fichier).
-- Les pièces jointes sont stockées hors du webroot, chiffrées ; seules leurs métadonnées sont en base.
-- Les règles marquées [À VALIDER] dans le cahier des charges restent paramétrables et ne sont pas imposées ici.
-- Fuseau horaire : toutes les dates-heures sont en UTC. Chaque connexion de l'application doit faire SET time_zone = '+00:00'.
--
-- CLÉS PRIMAIRES (version 2) : on utilise la clé métier quand elle est unique, stable et reprise par beaucoup de tables :
--   agents.matricule · types_conge.code · roles.code · droits.code · unites_organisation.code · zones_affectation.code
--   demandes_conge.numero · soldes_annuels (matricule, annee) · jours_feries.date_jour · types_contrat.code
-- Les tables d'événements, de journaux et de lignes gardent un identifiant technique (id), plus sûr quand rien de métier n'est unique.
-- Toute clé étrangère vers une clé métier est en ON UPDATE CASCADE : corriger un matricule se propage partout (ON DELETE reste RESTRICT).
-- La table « agents » (ancienne « employes ») est le personnel ; « utilisateurs » ne contient que les comptes de connexion.
-- Conventions : noms de tables et de champs en français ; cree_le / modifie_le = horodatages ;
--   supprime = suppression logique (vrai = supprimé) ; actif = élément utilisable (faux = désactivé).

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS `congeo`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `congeo`;


-- Organisation hiérarchique : direction > agence > service. La clé primaire est le code (ex. DTAE, DTAO).
-- La ZONE n'est plus dans cette hiérarchie : c'est le lieu d'affectation de l'agent (4 zones), voir zones_affectation.
CREATE TABLE IF NOT EXISTS unites_organisation (
  code VARCHAR(30) NOT NULL,
  parent_code VARCHAR(30) NULL,
  type ENUM('direction','agence','service') NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  -- Le code d'une unité ne change pas une fois créé (la FK vers le parent est donc sans CASCADE : MySQL l'interdit avec un CHECK).
  cle_parent VARCHAR(30) GENERATED ALWAYS AS (IFNULL(parent_code, '')) VIRTUAL,
  PRIMARY KEY (code),
  UNIQUE KEY uniq_unite_parent_libelle (cle_parent, libelle),
  KEY idx_unite_parent_type (parent_code, type, actif),
  CONSTRAINT fk_unite_parent FOREIGN KEY (parent_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT ctrl_unite_code CHECK (CHAR_LENGTH(TRIM(code)) > 0),
  CONSTRAINT ctrl_unite_libelle CHECK (CHAR_LENGTH(TRIM(libelle)) > 0),
  CONSTRAINT ctrl_unite_parent CHECK (parent_code IS NULL OR parent_code <> code)
) ENGINE=InnoDB;

-- Les 4 zones de l'entreprise : elles précisent l'endroit où l'agent est affecté (colonne « ZONE » du classeur DRH).
CREATE TABLE IF NOT EXISTS zones_affectation (
  code VARCHAR(20) NOT NULL,
  libelle VARCHAR(100) NOT NULL,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (code),
  UNIQUE KEY uniq_zone_libelle (libelle),
  CONSTRAINT ctrl_zone_libelle CHECK (CHAR_LENGTH(TRIM(libelle)) > 0)
) ENGINE=InnoDB;

-- Barème d'ancienneté uniquement. Les permissions exceptionnelles ont leur table (evenements_permission)
-- et la durée de la maternité est portée par conges_maternite et parametres.
CREATE TABLE IF NOT EXISTS baremes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle VARCHAR(100) NOT NULL,
  date_effet DATE NOT NULL,
  renseigne BOOLEAN NOT NULL DEFAULT FALSE,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bareme_effet (date_effet, actif),
  CONSTRAINT ctrl_bareme_libelle CHECK (CHAR_LENGTH(TRIM(libelle)) > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tranches_bareme (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bareme_id BIGINT UNSIGNED NOT NULL,
  annees_min SMALLINT UNSIGNED NOT NULL,
  annees_max SMALLINT UNSIGNED NULL,
  jours DECIMAL(6,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tranche_bareme_min (bareme_id, annees_min),
  KEY idx_tranche_bareme_range (bareme_id, annees_min, annees_max),
  CONSTRAINT fk_tranche_bareme FOREIGN KEY (bareme_id) REFERENCES baremes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_tranche_annees CHECK (annees_max IS NULL OR annees_max >= annees_min),
  CONSTRAINT ctrl_tranche_jours CHECK (jours >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories_personnel (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle VARCHAR(100) NOT NULL,
  bareme_id BIGINT UNSIGNED NOT NULL,
  date_effet DATE NOT NULL,
  regles JSON NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_categorie_effet (libelle, date_effet),
  KEY idx_categorie_bareme (bareme_id, actif, date_effet),
  CONSTRAINT fk_categorie_bareme FOREIGN KEY (bareme_id) REFERENCES baremes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Clé primaire = code (conge_annuel, maternite...). Les champs code_paie, duree_max_jours... servent aux contrôles et à l'export Paie.
CREATE TABLE IF NOT EXISTS types_conge (
  code VARCHAR(30) NOT NULL,
  libelle VARCHAR(100) NOT NULL,
  decompte ENUM('ouvrables','calendaires','autre') NOT NULL,
  deduit_du_solde BOOLEAN NOT NULL DEFAULT FALSE,
  effet_acquisition ENUM('maintient','suspend') NOT NULL,
  -- Plafond de jours pour lesquels l'acquisition est maintenue (ex. permissions : limite de 10 jours). NULL = sans plafond.
  plafond_maintien_acquisition_jours DECIMAL(6,2) NULL,
  pieces_obligatoires JSON NULL,
  code_paie VARCHAR(30) NULL,
  duree_max_jours DECIMAL(6,2) NULL,
  preavis_jours SMALLINT UNSIGNED NULL,
  fractionnable BOOLEAN NOT NULL DEFAULT FALSE,
  couleur_calendrier CHAR(7) NULL,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (code),
  KEY idx_type_conge_actif (actif, deduit_du_solde),
  CONSTRAINT ctrl_type_conge_code CHECK (CHAR_LENGTH(TRIM(code)) > 0),
  CONSTRAINT ctrl_type_conge_plafond CHECK (plafond_maintien_acquisition_jours IS NULL OR plafond_maintien_acquisition_jours >= 0),
  CONSTRAINT ctrl_type_conge_duree_max CHECK (duree_max_jours IS NULL OR duree_max_jours > 0)
) ENGINE=InnoDB;

-- Barème des permissions exceptionnelles par événement familial (mariage, naissance, décès...).
-- Aucune ligne n'est préremplie : le DRH saisit les durées selon la loi et la convention collective.
CREATE TABLE IF NOT EXISTS evenements_permission (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  date_effet DATE NOT NULL,
  renseigne BOOLEAN NOT NULL DEFAULT FALSE,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_evenement_permission_version (code, date_effet),
  KEY idx_evenement_permission_actif (actif, date_effet),
  CONSTRAINT ctrl_evenement_permission_libelle CHECK (CHAR_LENGTH(TRIM(libelle)) > 0),
  CONSTRAINT ctrl_evenement_permission_jours CHECK (jours >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parametres (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cle VARCHAR(100) NOT NULL,
  valeur JSON NOT NULL,
  portee_unite_code VARCHAR(30) NULL,
  portee_categorie_id BIGINT UNSIGNED NULL,
  date_effet DATE NOT NULL,
  statut ENUM('en_attente','valide') NOT NULL DEFAULT 'en_attente',
  cree_par BIGINT UNSIGNED NULL,
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  cle_portee_unite VARCHAR(30) GENERATED ALWAYS AS (IFNULL(portee_unite_code, '')) VIRTUAL,
  cle_portee_categorie BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(portee_categorie_id, 0)) STORED,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_parametre_version (cle, date_effet, cle_portee_unite, cle_portee_categorie),
  KEY idx_parametre_recherche (cle, statut, date_effet),
  CONSTRAINT fk_parametre_unite FOREIGN KEY (portee_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_parametre_categorie FOREIGN KEY (portee_categorie_id) REFERENCES categories_personnel(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_parametre_portee CHECK (portee_unite_code IS NULL OR portee_categorie_id IS NULL),
  CONSTRAINT ctrl_parametre_validation CHECK ((statut = 'en_attente' AND valide_par IS NULL AND valide_le IS NULL) OR (statut = 'valide' AND valide_par IS NOT NULL AND valide_le IS NOT NULL))
) ENGINE=InnoDB;

-- Compteurs de numérotation (demandes, décisions, références de courrier) : un compteur par code et par année.
-- Prise d'un numéro sans doublon, même avec plusieurs utilisateurs en même temps :
--   INSERT INTO compteurs_numerotation (code, annee, dernier_numero) VALUES ('DEMANDE', 2026, LAST_INSERT_ID(1))
--   ON DUPLICATE KEY UPDATE dernier_numero = LAST_INSERT_ID(dernier_numero + 1);
--   SELECT LAST_INSERT_ID();
CREATE TABLE IF NOT EXISTS compteurs_numerotation (
  code VARCHAR(30) NOT NULL,
  annee SMALLINT UNSIGNED NOT NULL,
  dernier_numero INT UNSIGNED NOT NULL DEFAULT 0,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (code, annee)
) ENGINE=InnoDB;

-- Comptes, rôles et autorisations. Les mots de passe sont uniquement des empreintes sécurisées.
CREATE TABLE IF NOT EXISTS utilisateurs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifiant VARCHAR(60) NOT NULL,
  nom VARCHAR(150) NOT NULL,
  -- Lien avec la fiche agent : permet d'empêcher qu'un chef approuve son propre congé (clé étrangère ajoutée plus bas).
  matricule VARCHAR(20) NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  double_authentification_active BOOLEAN NOT NULL DEFAULT FALSE,
  secret_double_authentification_chiffre TEXT NULL,
  statut ENUM('actif','verrouille','desactive','expire') NOT NULL DEFAULT 'actif',
  echecs_consecutifs SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  verrouille_jusqu_au DATETIME NULL,
  changement_mdp_obligatoire BOOLEAN NOT NULL DEFAULT TRUE,
  date_expiration DATE NULL,
  cumul_autorise_par BIGINT UNSIGNED NULL,
  dernier_acces DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_utilisateur_identifiant (identifiant),
  UNIQUE KEY uniq_utilisateur_agent (matricule),
  KEY idx_utilisateur_statut (statut, date_expiration),
  KEY idx_utilisateur_verrouillage (verrouille_jusqu_au),
  CONSTRAINT fk_utilisateur_cumul FOREIGN KEY (cumul_autorise_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_utilisateur_identifiant CHECK (CHAR_LENGTH(TRIM(identifiant)) > 0),
  CONSTRAINT ctrl_utilisateur_double_authentification CHECK (double_authentification_active = FALSE OR secret_double_authentification_chiffre IS NOT NULL)
) ENGINE=InnoDB;

-- Rôles : clé primaire = code (administrateur, drh...).
CREATE TABLE IF NOT EXISTS roles (
  code VARCHAR(30) NOT NULL,
  libelle VARCHAR(100) NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS droits (
  code VARCHAR(80) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  module VARCHAR(40) NOT NULL DEFAULT 'general',
  PRIMARY KEY (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_utilisateur (
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  role_code VARCHAR(30) NOT NULL,
  attribue_par BIGINT UNSIGNED NULL,
  attribue_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, role_code),
  KEY idx_role_utilisateur_role (role_code, utilisateur_id),
  CONSTRAINT fk_role_utilisateur_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_utilisateur_role FOREIGN KEY (role_code) REFERENCES roles(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_role_utilisateur_attribue FOREIGN KEY (attribue_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS droit_role (
  role_code VARCHAR(30) NOT NULL,
  droit_code VARCHAR(80) NOT NULL,
  PRIMARY KEY (role_code, droit_code),
  CONSTRAINT fk_droit_role_role FOREIGN KEY (role_code) REFERENCES roles(code) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_droit_role_droit FOREIGN KEY (droit_code) REFERENCES droits(code) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Périmètre d'un utilisateur : une unité (direction/agence/service) OU une zone d'affectation.
CREATE TABLE IF NOT EXISTS perimetres_utilisateur (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  unite_code VARCHAR(30) NULL,
  zone_code VARCHAR(20) NULL,
  cle_perimetre VARCHAR(60) GENERATED ALWAYS AS (CONCAT(IFNULL(unite_code, ''), '|', IFNULL(zone_code, ''))) VIRTUAL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_perimetre (utilisateur_id, cle_perimetre),
  KEY idx_perimetre_unite (unite_code, utilisateur_id),
  KEY idx_perimetre_zone (zone_code, utilisateur_id),
  CONSTRAINT fk_perimetre_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_perimetre_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_perimetre_zone FOREIGN KEY (zone_code) REFERENCES zones_affectation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT ctrl_perimetre_un_seul CHECK ((unite_code IS NULL) <> (zone_code IS NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historique_mots_de_passe (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  empreinte VARCHAR(255) NOT NULL,
  date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_historique_mdp_user_date (utilisateur_id, date),
  CONSTRAINT fk_historique_mdp_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Gabarits de documents avec versions immuables pour conserver les pièces déjà émises.
CREATE TABLE IF NOT EXISTS modeles_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  version SMALLINT UNSIGNED NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  chemin_fichier VARCHAR(255) NOT NULL,
  empreinte CHAR(64) NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_par BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_modele_version (code, version),
  UNIQUE KEY uniq_modele_id_version (id, version),
  KEY idx_modele_actif (code, actif),
  CONSTRAINT fk_modele_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gabarits_exportation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(150) NOT NULL,
  type_exportation ENUM('conges_annuels','conges_sans_solde','conges_maladie','conges_maternite','permissions_formation','agents_sortants','rappels_interruptions') NOT NULL,
  colonnes JSON NOT NULL,
  format_date VARCHAR(30) NOT NULL,
  separateur VARCHAR(5) NOT NULL,
  encodage VARCHAR(30) NOT NULL DEFAULT 'UTF-8',
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_gabarit_nom_type (nom, type_exportation),
  KEY idx_gabarit_actif (type_exportation, actif)
) ENGINE=InnoDB;

-- Référentiel des intitulés de poste (le classeur DRH en contient plus de 1 500 variantes à normaliser avec alias_referentiel).
CREATE TABLE IF NOT EXISTS postes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle VARCHAR(200) NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_poste_libelle (libelle),
  CONSTRAINT ctrl_poste_libelle CHECK (CHAR_LENGTH(TRIM(libelle)) > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS types_contrat (
  code VARCHAR(20) NOT NULL,
  libelle VARCHAR(100) NOT NULL,
  a_date_fin BOOLEAN NOT NULL DEFAULT FALSE,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (code)
) ENGINE=InnoDB;

-- AGENTS = le personnel dont on gère les congés (ancienne table « employes », renommée). Clé primaire = MATRICULE (texte : on garde les zéros initiaux).
-- Un agent n'est pas un utilisateur : un utilisateur (table utilisateurs) est un compte de connexion, éventuellement lié à un agent par son matricule.
-- Tolérance à l'import : si une information du classeur DRH manque ou est invalide, l'agent est quand même créé avec dossier_incomplet = vrai
-- et la liste des champs à compléter dans champs_manquants. Rien n'est bloqué ; les anomalies sont suivies dans anomalies_donnees.
CREATE TABLE IF NOT EXISTS agents (
  matricule VARCHAR(20) NOT NULL,
  civilite ENUM('Monsieur','Madame') NULL,
  nom VARCHAR(100) NOT NULL,
  prenoms VARCHAR(150) NOT NULL DEFAULT '',
  date_naissance DATE NULL,
  sexe ENUM('M','F') NULL,
  date_embauche DATE NULL,
  -- Si l'ancienneté reconnue diffère de l'embauche (reprise d'ancienneté), elle est saisie ici.
  date_anciennete_reconnue DATE NULL,
  -- Droit à la jouissance du congé : 12 mois après l'embauche (art. 224). Les interruptions éventuelles sont dans periodes_service.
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
  -- Valeurs d'ouverture (migration du classeur). Après la mise en service, la dernière reprise se lit dans la vue v_derniere_reprise.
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
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS enfants (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  nom VARCHAR(100) NOT NULL,
  prenoms VARCHAR(150) NOT NULL,
  date_naissance DATE NOT NULL,
  justificatif_id BIGINT UNSIGNED NULL,
  compte_dans_calcul BOOLEAN NOT NULL DEFAULT TRUE,
  date_sortie_calcul DATE NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id),
  KEY idx_enfant_agent_age (matricule, compte_dans_calcul, date_naissance),
  CONSTRAINT fk_enfant_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_enfant_nom CHECK (CHAR_LENGTH(TRIM(nom)) > 0)
) ENGINE=InnoDB;

-- Responsable d'une unité (chef de service, chef de zone, directeur) avec historique : sert à savoir qui valide.
CREATE TABLE IF NOT EXISTS responsables_unite (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  unite_code VARCHAR(30) NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_responsable_unite_dates (unite_code, date_debut, date_fin),
  KEY idx_responsable_agent_dates (matricule, date_debut, date_fin),
  CONSTRAINT fk_responsable_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_responsable_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_responsable_dates CHECK (date_fin IS NULL OR date_fin >= date_debut)
) ENGINE=InnoDB;

-- Historique des affectations (mutations). agents.unite_code et agents.zone_code restent l'affectation en cours.
-- Une seule affectation ouverte (date_fin vide) par agent.
CREATE TABLE IF NOT EXISTS affectations_agent (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  unite_code VARCHAR(30) NOT NULL,
  zone_code VARCHAR(20) NULL,
  poste_id BIGINT UNSIGNED NULL,
  poste_libelle VARCHAR(200) NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NULL,
  motif VARCHAR(255) NULL,
  cle_affectation_ouverte VARCHAR(20) GENERATED ALWAYS AS (IF(date_fin IS NULL, matricule, NULL)) VIRTUAL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_affectation_ouverte (cle_affectation_ouverte),
  KEY idx_affectation_agent_dates (matricule, date_debut, date_fin),
  KEY idx_affectation_unite_dates (unite_code, date_debut, date_fin),
  KEY idx_affectation_zone_dates (zone_code, date_debut, date_fin),
  CONSTRAINT fk_affectation_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_affectation_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_affectation_zone FOREIGN KEY (zone_code) REFERENCES zones_affectation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_affectation_poste FOREIGN KEY (poste_id) REFERENCES postes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_affectation_dates CHECK (date_fin IS NULL OR date_fin >= date_debut)
) ENGINE=InnoDB;

-- Règles qui génèrent les jours fériés de chaque année : jour fixe, jour lié à Pâques (dates mobiles), ou jour annoncé / décrété.
CREATE TABLE IF NOT EXISTS modeles_jours_feries (
  code VARCHAR(40) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  type_regle ENUM('fixe','paques_relatif','annonce','decrete') NOT NULL,
  mois TINYINT UNSIGNED NULL,
  jour TINYINT UNSIGNED NULL,
  decalage_paques SMALLINT NULL,
  chome BOOLEAN NOT NULL DEFAULT TRUE,
  paye BOOLEAN NOT NULL DEFAULT TRUE,
  date_effet DATE NOT NULL,
  date_fin_effet DATE NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (code),
  CONSTRAINT ctrl_modele_ferie_fixe CHECK (type_regle <> 'fixe' OR (mois BETWEEN 1 AND 12 AND jour BETWEEN 1 AND 31)),
  CONSTRAINT ctrl_modele_ferie_paques CHECK (type_regle <> 'paques_relatif' OR decalage_paques IS NOT NULL),
  CONSTRAINT ctrl_modele_ferie_dates CHECK (date_fin_effet IS NULL OR date_fin_effet >= date_effet)
) ENGINE=InnoDB;

-- Une année du calendrier reste « provisoire » tant que les jours fériés annoncés ne sont pas confirmés (EF-CAL-04).
CREATE TABLE IF NOT EXISTS annees_calendrier (
  annee SMALLINT UNSIGNED NOT NULL,
  statut ENUM('provisoire','confirme') NOT NULL DEFAULT 'provisoire',
  confirme_par BIGINT UNSIGNED NULL,
  confirme_le DATETIME NULL,
  note VARCHAR(255) NULL,
  PRIMARY KEY (annee),
  CONSTRAINT fk_annee_calendrier_confirmateur FOREIGN KEY (confirme_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_annee_calendrier_confirmation CHECK (statut = 'provisoire' OR (confirme_par IS NOT NULL AND confirme_le IS NOT NULL))
) ENGINE=InnoDB;

-- Jours fériés : la date est la clé primaire (un seul jour férié par date).
CREATE TABLE IF NOT EXISTS jours_feries (
  date_jour DATE NOT NULL,
  annee SMALLINT UNSIGNED GENERATED ALWAYS AS (YEAR(date_jour)) STORED,
  libelle VARCHAR(150) NOT NULL,
  source ENUM('fixe','calcule','sous_annonce','decrete') NOT NULL,
  modele_code VARCHAR(40) NULL,
  chome BOOLEAN NOT NULL DEFAULT TRUE,
  paye BOOLEAN NOT NULL DEFAULT TRUE,
  recuperable BOOLEAN NOT NULL DEFAULT FALSE,
  reference_communique VARCHAR(200) NULL,
  publie_le DATE NULL,
  saisi_par BIGINT UNSIGNED NOT NULL,
  saisi_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (date_jour),
  KEY idx_jour_ferie_annee_actif (annee, actif, chome),
  CONSTRAINT fk_jour_ferie_modele FOREIGN KEY (modele_code) REFERENCES modeles_jours_feries(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_jour_ferie_auteur FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_jour_ferie_reference CHECK (source NOT IN ('sous_annonce','decrete') OR reference_communique IS NOT NULL)
) ENGINE=InnoDB;

-- Un solde par agent et par année : la clé primaire est (matricule, annee).
-- Soldes = projection rapide ; mouvements_solde = journal de référence (jamais modifié, voir les déclencheurs).
-- Majorations d'ancienneté et d'enfants : recalculées et créditées CHAQUE ANNÉE (une seule fois par année et par nature, voir mouvements_solde).
-- reporte_entrant = jours reportés de l'exercice précédent (colonnes « suspens » du classeur DRH).
CREATE TABLE IF NOT EXISTS soldes_annuels (
  matricule VARCHAR(20) NOT NULL,
  annee SMALLINT UNSIGNED NOT NULL,
  reporte_entrant DECIMAL(6,2) NOT NULL DEFAULT 0,
  acquis DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_anciennete DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_enfants DECIMAL(6,2) NOT NULL DEFAULT 0,
  consomme DECIMAL(6,2) NOT NULL DEFAULT 0,
  reserve DECIMAL(6,2) NOT NULL DEFAULT 0,
  expire DECIMAL(6,2) NOT NULL DEFAULT 0,
  fiabilite ENUM('confirme','estime','a_verifier') NOT NULL DEFAULT 'a_verifier',
  source ENUM('calcul','import','correction') NOT NULL DEFAULT 'import',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (matricule, annee),
  KEY idx_solde_annee_fiabilite (annee, fiabilite),
  KEY idx_solde_fiabilite_annee (fiabilite, annee, matricule),
  CONSTRAINT fk_solde_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_solde_valeurs CHECK (reporte_entrant >= 0 AND acquis >= 0 AND jours_anciennete >= 0 AND jours_enfants >= 0 AND consomme >= 0 AND reserve >= 0 AND expire >= 0)
) ENGINE=InnoDB;

-- Demandes de congé : la clé primaire est le NUMÉRO de la demande (ex. DEM-2026-000123), attribué à la création (même en brouillon).
-- Règle de décompte : les jours sont RÉSERVÉS à l'approbation et DÉDUITS À LA DATE DE DÉPART (date_imputation, tâche planifiée « imputation_departs »).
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
  -- Durée du congé (colonne « Durée » du classeur DRH), distincte des jours demandés : calculée par le serveur.
  duree_jours_ouvrables DECIMAL(6,2) NULL,
  duree_jours_calendaires DECIMAL(6,2) NULL,
  -- Copie pratique de reprises_service (mise à jour dans la même transaction).
  date_reprise_reelle DATE NULL,
  date_depart_reel DATE NULL,
  interimaire_matricule VARCHAR(20) NULL,
  contact_pendant_conge VARCHAR(150) NULL,
  -- Champs propres à certains types de congé
  motif TEXT NULL,
  date_certificat_medical DATE NULL,
  duree_certificat_jours DECIMAL(6,2) NULL,
  intitule_formation VARCHAR(200) NULL,
  organisme_formation VARCHAR(200) NULL,
  -- Formulaire de demande : « Allez-vous quitter le territoire national ? Si oui, destination »
  quitte_territoire BOOLEAN NOT NULL DEFAULT FALSE,
  destination VARCHAR(150) NULL,
  -- Cadre « Confirmation Direction » du formulaire : la Direction peut approuver moins de jours que demandé
  jours_approuves DECIMAL(6,2) NULL,
  jours_a_reporter DECIMAL(6,2) NULL,
  statut ENUM('brouillon','incomplet','attente_n1','attente_drh','approuvee','en_cours','reprise_constatee','cloturee','refusee','annulee','interrompue') NOT NULL DEFAULT 'brouillon',
  origine ENUM('saisie','ocr','plan','collectif','import') NOT NULL DEFAULT 'saisie',
  avant_application BOOLEAN NOT NULL DEFAULT FALSE,
  jours_deja_deduits BOOLEAN NULL,
  -- Imputation au solde : faite à la date de départ.
  date_imputation DATE NULL,
  imputee BOOLEAN NOT NULL DEFAULT FALSE,
  solde_avant DECIMAL(7,2) NULL,
  solde_apres DECIMAL(7,2) NULL,
  calcul_fige JSON NULL,
  ligne_plan_id BIGINT UNSIGNED NULL,
  conge_collectif_id BIGINT UNSIGNED NULL,
  -- Annulation ou interruption (motif obligatoire) ; demande_origine_numero relie une prolongation ou une modification à la demande d'origine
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
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS periodes_demande (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_periode_demande_dates (demande_numero, date_debut, date_fin),
  CONSTRAINT fk_periode_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_periode_dates CHECK (date_fin >= date_debut AND jours > 0)
) ENGINE=InnoDB;

-- Congé de maternité (articles 207 à 212) : une ligne par demande de type maternité.
-- Les durées sont figées pour chaque dossier (elles restent paramétrables dans parametres) ; les dates sont calculées par le serveur.
CREATE TABLE IF NOT EXISTS conges_maternite (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  date_presumee_accouchement DATE NOT NULL,
  date_accouchement_reelle DATE NULL,
  nombre_naissances TINYINT UNSIGNED NOT NULL DEFAULT 1,
  prolongation_maladie BOOLEAN NOT NULL DEFAULT FALSE,
  semaines_prenatal TINYINT UNSIGNED NOT NULL DEFAULT 6,
  semaines_postnatal TINYINT UNSIGNED NOT NULL DEFAULT 8,
  semaines_prolongation_maladie TINYINT UNSIGNED NOT NULL DEFAULT 0,
  semaines_supplementaires_naissances_multiples TINYINT UNSIGNED NOT NULL DEFAULT 0,
  date_debut_prenatal DATE NULL,
  date_fin_prenatal DATE NULL,
  date_debut_postnatal DATE NULL,
  date_fin_postnatal DATE NULL,
  rappel_envoye BOOLEAN NOT NULL DEFAULT FALSE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_maternite_demande (demande_numero),
  KEY idx_maternite_date_presumee (date_presumee_accouchement),
  KEY idx_maternite_rappel (rappel_envoye, date_fin_postnatal),
  CONSTRAINT fk_maternite_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_maternite_naissances CHECK (nombre_naissances >= 1),
  CONSTRAINT ctrl_maternite_prolongation CHECK (prolongation_maladie = TRUE OR semaines_prolongation_maladie = 0),
  CONSTRAINT ctrl_maternite_multiples CHECK (nombre_naissances > 1 OR semaines_supplementaires_naissances_multiples = 0),
  CONSTRAINT ctrl_maternite_dates_prenatal CHECK (date_debut_prenatal IS NULL OR date_fin_prenatal IS NULL OR date_fin_prenatal >= date_debut_prenatal),
  CONSTRAINT ctrl_maternite_dates_postnatal CHECK (date_debut_postnatal IS NULL OR date_fin_postnatal IS NULL OR date_fin_postnatal >= date_debut_postnatal)
) ENGINE=InnoDB;

-- Visa ou approbation « par lot » (EF-DEM) : un lot regroupe plusieurs demandes validées en une seule action.
CREATE TABLE IF NOT EXISTS lots_validation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  niveau ENUM('niveau1','approbation') NOT NULL,
  unite_code VARCHAR(30) NULL,
  nb_demandes INT UNSIGNED NOT NULL DEFAULT 0,
  commentaire VARCHAR(255) NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lot_validation_date (cree_le),
  CONSTRAINT fk_lot_validation_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_lot_validation_auteur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS validations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  etape ENUM('niveau1','approbation') NOT NULL,
  decision ENUM('valide','approuve','refuse','renvoie') NOT NULL,
  motif TEXT NULL,
  auteur_id BIGINT UNSIGNED NOT NULL,
  par_delegation_de BIGINT UNSIGNED NULL,
  lot_validation_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_validation_demande_date (demande_numero, cree_le),
  KEY idx_validation_auteur_date (auteur_id, cree_le),
  KEY idx_validation_lot (lot_validation_id),
  CONSTRAINT fk_validation_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_validation_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_validation_delegant FOREIGN KEY (par_delegation_de) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_validation_lot FOREIGN KEY (lot_validation_id) REFERENCES lots_validation(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_validation_refus_motif CHECK (decision <> 'refuse' OR (motif IS NOT NULL AND CHAR_LENGTH(TRIM(motif)) > 0))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS derogations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  motif TEXT NOT NULL,
  piece_id BIGINT UNSIGNED NULL,
  accordee BOOLEAN NOT NULL,
  accordee_par BIGINT UNSIGNED NOT NULL,
  decidee_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_derogation_demande_date (demande_numero, decidee_le),
  CONSTRAINT fk_derogation_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_derogation_auteur FOREIGN KEY (accordee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_derogation_motif CHECK (CHAR_LENGTH(TRIM(motif)) > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS suppleances (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  delegant_id BIGINT UNSIGNED NOT NULL,
  suppleant_id BIGINT UNSIGNED NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  perimetre_unite_code VARCHAR(30) NOT NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_suppleance_perimetre_dates (perimetre_unite_code, date_debut, date_fin),
  KEY idx_suppleance_suppleant_dates (suppleant_id, date_debut, date_fin),
  CONSTRAINT fk_suppleance_delegant FOREIGN KEY (delegant_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_suppleance_suppleant FOREIGN KEY (suppleant_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_suppleance_unite FOREIGN KEY (perimetre_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_suppleance_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_suppleance_dates CHECK (date_fin >= date_debut),
  CONSTRAINT ctrl_suppleance_user CHECK (delegant_id <> suppleant_id)
) ENGINE=InnoDB;

-- Continuité de service, périodes bloquées et congés collectifs
CREATE TABLE IF NOT EXISTS effectifs_minimaux (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  unite_code VARCHAR(30) NOT NULL,
  seuil DECIMAL(7,2) NOT NULL,
  unite_seuil ENUM('nombre','pourcentage') NOT NULL,
  mode ENUM('alerte','blocage') NOT NULL,
  date_effet DATE NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_effectif_unite_effet (unite_code, date_effet),
  KEY idx_effectif_actif_date (actif, date_effet),
  CONSTRAINT fk_effectif_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_effectif_seuil CHECK (seuil > 0 AND (unite_seuil <> 'pourcentage' OR seuil <= 100))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS periodes_bloquees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  perimetre_unite_code VARCHAR(30) NULL,
  motif VARCHAR(255) NOT NULL,
  mode ENUM('alerte','blocage') NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_periode_bloquee_dates (date_debut, date_fin, actif),
  KEY idx_periode_bloquee_unite (perimetre_unite_code, date_debut, date_fin),
  CONSTRAINT fk_periode_bloquee_unite FOREIGN KEY (perimetre_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_periode_bloquee_auteur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_periode_bloquee_dates CHECK (date_fin >= date_debut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS conges_collectifs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle VARCHAR(150) NOT NULL,
  perimetre_unite_code VARCHAR(30) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  statut ENUM('brouillon','soumis','valide','annule') NOT NULL DEFAULT 'brouillon',
  cree_par BIGINT UNSIGNED NOT NULL,
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_conge_collectif_unite_dates (perimetre_unite_code, date_debut, date_fin),
  KEY idx_conge_collectif_statut (statut, date_debut),
  CONSTRAINT fk_conge_collectif_unite FOREIGN KEY (perimetre_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_conge_collectif_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_conge_collectif_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_conge_collectif_dates CHECK (date_fin >= date_debut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exclusions_conge_collectif (
  conge_collectif_id BIGINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  motif VARCHAR(255) NULL,
  exclu_par BIGINT UNSIGNED NOT NULL,
  exclu_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (conge_collectif_id, matricule),
  CONSTRAINT fk_exclusion_collectif FOREIGN KEY (conge_collectif_id) REFERENCES conges_collectifs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_exclusion_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_exclusion_auteur FOREIGN KEY (exclu_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Plans pluriannuels versionnés; une empreinte canonique du périmètre permet d'empêcher deux versions validées concurrentes.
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
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS observations_plan (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_id BIGINT UNSIGNED NOT NULL,
  auteur_id BIGINT UNSIGNED NOT NULL,
  unite_code VARCHAR(30) NULL,
  texte TEXT NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_observation_plan_date (plan_id, cree_le),
  KEY idx_observation_unite (unite_code, cree_le),
  CONSTRAINT fk_observation_plan FOREIGN KEY (plan_id) REFERENCES plans_conges(id) ON DELETE RESTRICT,
  CONSTRAINT fk_observation_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_observation_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_observation_texte CHECK (CHAR_LENGTH(TRIM(texte)) > 0)
) ENGINE=InnoDB;

-- Pièces, documents produits et OCR. Aucun contenu de fichier n'est enregistré dans un chemin public.
CREATE TABLE IF NOT EXISTS pieces_jointes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NULL,
  demande_numero VARCHAR(30) NULL,
  type ENUM('formulaire','lettre_demande','certificat_medical','certificat_grossesse','certificat_prolongation','certificat_reprise','attestation_formation','extrait_naissance','decision','attestation','autre') NOT NULL,
  fichier_chiffre VARCHAR(255) NOT NULL,
  nom_origine VARCHAR(255) NOT NULL,
  type_mime VARCHAR(120) NULL,
  taille_octets BIGINT UNSIGNED NULL,
  empreinte CHAR(64) NOT NULL,
  version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  piece_precedente_id BIGINT UNSIGNED NULL,
  sensible BOOLEAN NOT NULL DEFAULT FALSE,
  -- Texte OCR toujours chiffré par l'application (les certificats médicaux ne doivent jamais être lisibles en clair en base).
  texte_ocr_chiffre LONGBLOB NULL,
  confiance_moyenne DECIMAL(5,2) NULL,
  statut ENUM('a_verifier','valide','rejete') NOT NULL DEFAULT 'a_verifier',
  date_document DATE NULL,
  conservation_jusqu_au DATE NULL,
  ajoute_par BIGINT UNSIGNED NOT NULL,
  ajoute_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id),
  KEY idx_piece_empreinte (empreinte),
  KEY idx_piece_demande_type (demande_numero, type, statut),
  KEY idx_piece_agent_type (matricule, type, supprime),
  KEY idx_piece_conservation (conservation_jusqu_au, supprime),
  KEY idx_piece_sensible_statut (sensible, statut),
  CONSTRAINT fk_piece_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_piece_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_piece_precedente FOREIGN KEY (piece_precedente_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_piece_auteur FOREIGN KEY (ajoute_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_piece_version CHECK (version >= 1),
  CONSTRAINT ctrl_piece_confiance CHECK (confiance_moyenne IS NULL OR confiance_moyenne BETWEEN 0 AND 100),
  CONSTRAINT ctrl_piece_taille CHECK (taille_octets IS NULL OR taille_octets > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documents_generes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type ENUM('decision','formulaire','attestation_reprise','attestation_conge','notification_refus','fiche_sortie','decision_collective','notification_maternite') NOT NULL,
  numero_ordre VARCHAR(30) NULL,
  matricule VARCHAR(20) NULL,
  demande_numero VARCHAR(30) NULL,
  modele_id BIGINT UNSIGNED NOT NULL,
  version_modele SMALLINT UNSIGNED NOT NULL,
  fichier_chiffre VARCHAR(255) NOT NULL,
  empreinte CHAR(64) NOT NULL,
  signe_scanne_id BIGINT UNSIGNED NULL,
  genere_par BIGINT UNSIGNED NOT NULL,
  genere_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_document_numero (numero_ordre),
  KEY idx_document_agent_date (matricule, genere_le),
  KEY idx_document_demande_type (demande_numero, type),
  CONSTRAINT fk_document_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_document_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_document_modele_version FOREIGN KEY (modele_id, version_modele) REFERENCES modeles_documents(id, version) ON DELETE RESTRICT,
  CONSTRAINT fk_document_scan FOREIGN KEY (signe_scanne_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_document_auteur FOREIGN KEY (genere_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Journal des soldes, jamais modifié ni supprimé (déclencheurs en fin de fichier). Une erreur se corrige par un nouveau mouvement.
-- Idempotence : un crédit mensuel n'existe qu'une fois par agent et par mois ; une majoration d'ancienneté ou d'enfants qu'une fois par agent et par année.
-- Date de départ : la nature « conge_pris » est écrite à la date de départ du congé (date_effet = date de départ) ; « reservation » à l'approbation.
CREATE TABLE IF NOT EXISTS mouvements_solde (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  annee SMALLINT UNSIGNED NOT NULL,
  -- ordre et solde_apres sont calculés par le déclencheur declencheur_mouvement_calcul (le serveur est seul maître du cumul).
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
) ENGINE=InnoDB;

-- Reprises, sorties et rapprochement paie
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
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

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
) ENGINE=InnoDB;

-- Tableaux mensuels et lots d'export verrouillés; les lignes gardent un instantané JSON des données transmises.
CREATE TABLE IF NOT EXISTS tableaux_mensuels (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  annee SMALLINT UNSIGNED NOT NULL,
  mois TINYINT UNSIGNED NOT NULL,
  type_conge_code VARCHAR(30) NOT NULL,
  statut ENUM('preparation','controle','valide','transmis') NOT NULL DEFAULT 'preparation',
  vise_par BIGINT UNSIGNED NULL,
  valide_par BIGINT UNSIGNED NULL,
  date_validation DATETIME NULL,
  lot_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tableau_mois_type (annee, mois, type_conge_code),
  KEY idx_tableau_statut_mois (statut, annee, mois),
  CONSTRAINT fk_tableau_type FOREIGN KEY (type_conge_code) REFERENCES types_conge(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_tableau_viseur FOREIGN KEY (vise_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_tableau_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_tableau_mois CHECK (mois BETWEEN 1 AND 12),
  CONSTRAINT ctrl_tableau_validation CHECK (statut NOT IN ('valide','transmis') OR (valide_par IS NOT NULL AND date_validation IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lignes_tableau (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tableau_id BIGINT UNSIGNED NOT NULL,
  demande_numero VARCHAR(30) NOT NULL,
  rang SMALLINT UNSIGNED NOT NULL,
  valeurs JSON NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_ligne_tableau_rang (tableau_id, rang),
  UNIQUE KEY uniq_ligne_tableau_demande (tableau_id, demande_numero),
  CONSTRAINT fk_ligne_tableau_tableau FOREIGN KEY (tableau_id) REFERENCES tableaux_mensuels(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_tableau_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lots_exportation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero VARCHAR(30) NOT NULL,
  periode CHAR(7) NOT NULL,
  type_exportation ENUM('conges_annuels','conges_sans_solde','conges_maladie','conges_maternite','permissions_formation','agents_sortants','rappels_interruptions') NOT NULL,
  version ENUM('initiale','rectificative') NOT NULL DEFAULT 'initiale',
  lot_origine_id BIGINT UNSIGNED NULL,
  gabarit_id BIGINT UNSIGNED NOT NULL,
  tableau_id BIGINT UNSIGNED NOT NULL,
  statut ENUM('brouillon','valide','telecharge','traite','retour_recu') NOT NULL DEFAULT 'brouillon',
  empreinte CHAR(64) NULL,
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  telecharge_par BIGINT UNSIGNED NULL,
  telecharge_le DATETIME NULL,
  traite_par BIGINT UNSIGNED NULL,
  traite_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_lot_numero (numero),
  KEY idx_lot_periode_type (periode, type_exportation, version),
  KEY idx_lot_statut_periode (statut, periode),
  CONSTRAINT fk_lot_origine FOREIGN KEY (lot_origine_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_gabarit FOREIGN KEY (gabarit_id) REFERENCES gabarits_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_tableau FOREIGN KEY (tableau_id) REFERENCES tableaux_mensuels(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_telechargeur FOREIGN KEY (telecharge_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lot_traiteur FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_lot_periode CHECK (periode REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$'),
  CONSTRAINT ctrl_lot_verrouillage CHECK (statut = 'brouillon' OR (empreinte IS NOT NULL AND valide_par IS NOT NULL AND valide_le IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lignes_exportation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lot_id BIGINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  demande_numero VARCHAR(30) NULL,
  sortie_id BIGINT UNSIGNED NULL,
  type_conge VARCHAR(100) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  signalee BOOLEAN NOT NULL DEFAULT FALSE,
  motif_signalement VARCHAR(200) NULL,
  signalee_par BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ligne_exportation_lot (lot_id, id),
  KEY idx_ligne_exportation_agent (matricule, date_debut),
  KEY idx_ligne_exportation_signalee (lot_id, signalee),
  CONSTRAINT fk_ligne_exportation_lot FOREIGN KEY (lot_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_exportation_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ligne_exportation_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ligne_exportation_sortie FOREIGN KEY (sortie_id) REFERENCES sorties_agent(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_exportation_signale_par FOREIGN KEY (signalee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_ligne_exportation_dates CHECK (date_fin >= date_debut AND jours >= 0),
  CONSTRAINT ctrl_ligne_exportation_signalement CHECK (signalee = FALSE OR (motif_signalement IS NOT NULL AND signalee_par IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS retours_paie (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lot_id BIGINT UNSIGNED NOT NULL,
  fichier VARCHAR(255) NOT NULL,
  depose_par BIGINT UNSIGNED NOT NULL,
  depose_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nb_traites INT UNSIGNED NOT NULL DEFAULT 0,
  nb_rejets INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_retour_lot_date (lot_id, depose_le),
  CONSTRAINT fk_retour_lot FOREIGN KEY (lot_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_retour_deposant FOREIGN KEY (depose_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ecarts_rapprochement (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lot_id BIGINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  jours_drh DECIMAL(6,2) NULL,
  jours_paie DECIMAL(6,2) NULL,
  cause ENUM('non_traite','jours_differents','rejete','signale') NOT NULL,
  traitement ENUM('ouvert','explique','corrige') NOT NULL DEFAULT 'ouvert',
  commentaire TEXT NULL,
  traite_par BIGINT UNSIGNED NULL,
  traite_le DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_rapprochement_lot_traitement (lot_id, traitement),
  KEY idx_rapprochement_agent (matricule, lot_id),
  CONSTRAINT fk_rapprochement_lot FOREIGN KEY (lot_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_rapprochement_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_rapprochement_traiteur FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Impact d'un jour férié décrété sur des congés déjà approuvés ou en cours (EF-CAL-03).
-- Rien n'est appliqué tant que le DRH n'a pas confirmé ; un lot rectificatif est proposé si le mois est déjà transmis.
CREATE TABLE IF NOT EXISTS impacts_jour_decrete (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  jour_ferie_date DATE NOT NULL,
  demande_numero VARCHAR(30) NOT NULL,
  date_fin_avant DATE NOT NULL,
  date_reprise_avant DATE NOT NULL,
  date_fin_apres DATE NOT NULL,
  date_reprise_apres DATE NOT NULL,
  statut ENUM('a_confirmer','confirme','ignore') NOT NULL DEFAULT 'a_confirmer',
  document_rectificatif_id BIGINT UNSIGNED NULL,
  lot_rectificatif_id BIGINT UNSIGNED NULL,
  confirme_par BIGINT UNSIGNED NULL,
  confirme_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_impact_jour_demande (jour_ferie_date, demande_numero),
  KEY idx_impact_demande (demande_numero),
  KEY idx_impact_statut (statut, cree_le),
  CONSTRAINT fk_impact_jour_ferie FOREIGN KEY (jour_ferie_date) REFERENCES jours_feries(date_jour) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_impact_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_impact_document FOREIGN KEY (document_rectificatif_id) REFERENCES documents_generes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_impact_lot FOREIGN KEY (lot_rectificatif_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_impact_confirmateur FOREIGN KEY (confirme_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_impact_dates CHECK (date_fin_apres >= date_fin_avant AND date_reprise_avant > date_fin_avant AND date_reprise_apres > date_fin_apres),
  CONSTRAINT ctrl_impact_confirmation CHECK (statut <> 'confirme' OR (confirme_par IS NOT NULL AND confirme_le IS NOT NULL))
) ENGINE=InnoDB;

-- Import par prévisualisation : les lignes sont conservées en zone de staging jusqu'à confirmation explicite.
-- mode « tolerant » : une ligne avec anomalie non bloquante (date impossible, fin avant départ...) n'empêche pas l'import de l'agent ;
-- l'anomalie est enregistrée dans anomalies_donnees et le dossier est marqué incomplet. Seule l'absence ou le doublon de matricule rejette la ligne.
CREATE TABLE IF NOT EXISTS importations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type ENUM('personnel','soldes','conges_en_cours','historique','mise_a_jour') NOT NULL,
  mode ENUM('strict','tolerant') NOT NULL DEFAULT 'tolerant',
  fichier VARCHAR(255) NOT NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lignes_lues INT UNSIGNED NOT NULL DEFAULT 0,
  lignes_valides INT UNSIGNED NOT NULL DEFAULT 0,
  lignes_anomalie INT UNSIGNED NOT NULL DEFAULT 0,
  lignes_rejetees INT UNSIGNED NOT NULL DEFAULT 0,
  statut ENUM('controle','applique','annule') NOT NULL DEFAULT 'controle',
  applique_par BIGINT UNSIGNED NULL,
  applique_le DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_importation_type_statut_date (type, statut, cree_le),
  KEY idx_importation_createur_date (cree_par, cree_le),
  CONSTRAINT fk_importation_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_importation_appliqueur FOREIGN KEY (applique_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_importation_comptage CHECK (lignes_valides + lignes_anomalie + lignes_rejetees <= lignes_lues),
  CONSTRAINT ctrl_importation_application CHECK ((statut <> 'applique') OR (applique_par IS NOT NULL AND applique_le IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lignes_importation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  importation_id BIGINT UNSIGNED NOT NULL,
  numero_ligne INT UNSIGNED NOT NULL,
  donnees JSON NOT NULL,
  erreurs JSON NULL,
  statut ENUM('valide','anomalie','rejetee','exclue','appliquee') NOT NULL DEFAULT 'valide',
  -- Clé de l'objet créé (matricule de l'agent, numéro de demande...).
  entite_cle VARCHAR(64) NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_ligne_importation_numero (importation_id, numero_ligne),
  KEY idx_ligne_importation_statut (importation_id, statut),
  KEY idx_ligne_importation_entite (entite_cle),
  CONSTRAINT fk_ligne_importation_importation FOREIGN KEY (importation_id) REFERENCES importations(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  destinataire_id BIGINT UNSIGNED NOT NULL,
  type VARCHAR(50) NOT NULL,
  canal ENUM('application','courriel') NOT NULL DEFAULT 'application',
  priorite ENUM('normale','haute') NOT NULL DEFAULT 'normale',
  objet_type VARCHAR(60) NULL,
  objet_cle VARCHAR(64) NULL,
  lien VARCHAR(255) NULL,
  message VARCHAR(255) NOT NULL,
  lu BOOLEAN NOT NULL DEFAULT FALSE,
  date_notification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  envoye_le DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_notification_destinataire_lu_date (destinataire_id, lu, date_notification),
  KEY idx_notification_type_date (type, date_notification),
  KEY idx_notification_objet (objet_type, objet_cle),
  CONSTRAINT fk_notification_destinataire FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Journal d'audit append-only (déclencheurs en fin de fichier) : configurer aussi le compte SQL applicatif sans droits UPDATE/DELETE.
-- objet_cle contient la clé de l'objet concerné : matricule, numéro de demande, code ou identifiant numérique selon objet_type.
CREATE TABLE IF NOT EXISTS journal_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  horodatage DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  utilisateur_id BIGINT UNSIGNED NULL,
  role VARCHAR(30) NOT NULL,
  poste VARCHAR(100) NOT NULL,
  action VARCHAR(60) NOT NULL,
  objet_type VARCHAR(100) NULL,
  objet_cle VARCHAR(64) NULL,
  avant JSON NULL,
  apres JSON NULL,
  empreinte CHAR(64) NOT NULL,
  empreinte_precedente CHAR(64) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_audit_empreinte (empreinte),
  -- Une seule ligne peut suivre une empreinte donnée : la chaîne ne peut pas se couper en deux.
  -- La toute première ligne utilise 64 zéros comme empreinte précédente.
  UNIQUE KEY uniq_audit_empreinte_precedente (empreinte_precedente),
  KEY idx_audit_date_user (horodatage, utilisateur_id),
  KEY idx_audit_objet (objet_type, objet_cle, horodatage),
  KEY idx_audit_action_date (action, horodatage),
  CONSTRAINT fk_audit_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- NOUVELLES TABLES (ajoutées à la base d'origine)
-- ============================================================================

-- Import et qualité des données --------------------------------------------

-- Correspondance entre un libellé brut du classeur (« DTAE », « DTAE  », « Dir. Tech. ») et la valeur normalisée du référentiel.
CREATE TABLE IF NOT EXISTS alias_referentiel (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  referentiel ENUM('unite','zone','poste','civilite','type_contrat','categorie') NOT NULL,
  valeur_brute VARCHAR(255) NOT NULL,
  cle_normalisee VARCHAR(255) GENERATED ALWAYS AS (UPPER(TRIM(valeur_brute))) STORED,
  cible_code VARCHAR(50) NULL,
  cible_id BIGINT UNSIGNED NULL,
  statut ENUM('propose','valide','rejete') NOT NULL DEFAULT 'propose',
  cree_par BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_alias (referentiel, cle_normalisee),
  KEY idx_alias_statut (statut, referentiel),
  CONSTRAINT fk_alias_auteur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
  CONSTRAINT ctrl_alias_cible CHECK (cible_code IS NOT NULL OR cible_id IS NOT NULL OR statut <> 'valide')
) ENGINE=InnoDB;

-- File des anomalies de données à corriger après import. Elles ne bloquent rien : l'agent est importé, l'anomalie est suivie ici.
-- Le matricule n'est volontairement PAS une clé étrangère : il peut être vide, en doublon ou inconnu dans le classeur source.
CREATE TABLE IF NOT EXISTS anomalies_donnees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  importation_id BIGINT UNSIGNED NULL,
  numero_ligne INT UNSIGNED NULL,
  matricule VARCHAR(20) NULL,
  champ VARCHAR(60) NOT NULL,
  valeur_brute VARCHAR(255) NULL,
  code_anomalie VARCHAR(50) NOT NULL,
  gravite ENUM('bloquante','a_corriger','info') NOT NULL DEFAULT 'a_corriger',
  statut ENUM('ouverte','corrigee','ignoree') NOT NULL DEFAULT 'ouverte',
  commentaire VARCHAR(255) NULL,
  traite_par BIGINT UNSIGNED NULL,
  traite_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_anomalie_statut (statut, gravite, code_anomalie),
  KEY idx_anomalie_matricule (matricule),
  KEY idx_anomalie_importation (importation_id, numero_ligne),
  CONSTRAINT fk_anomalie_importation FOREIGN KEY (importation_id) REFERENCES importations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_anomalie_traiteur FOREIGN KEY (traite_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Demandes : historique et suivi ----------------------------------------------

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
) ENGINE=InnoDB;

-- Suivi de la reprise de service : confirmation réelle du retour, retard, relances, certificat médical de reprise.
CREATE TABLE IF NOT EXISTS reprises_service (
  demande_numero VARCHAR(30) NOT NULL,
  date_reprise_prevue DATE NOT NULL,
  date_reprise_reelle DATE NULL,
  retard_jours INT GENERATED ALWAYS AS (GREATEST(DATEDIFF(date_reprise_reelle, date_reprise_prevue), 0)) VIRTUAL,
  statut ENUM('attendue','confirmee','en_retard','absence_non_justifiee') NOT NULL DEFAULT 'attendue',
  confirmee_par BIGINT UNSIGNED NULL,
  confirmee_le DATETIME NULL,
  certificat_reprise_id BIGINT UNSIGNED NULL,
  nb_relances SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  derniere_relance_le DATETIME NULL,
  commentaire VARCHAR(255) NULL,
  PRIMARY KEY (demande_numero),
  KEY idx_reprise_statut_date (statut, date_reprise_prevue),
  CONSTRAINT fk_reprise_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_reprise_confirmateur FOREIGN KEY (confirmee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reprise_certificat FOREIGN KEY (certificat_reprise_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_reprise_confirmation CHECK (statut <> 'confirmee' OR (date_reprise_reelle IS NOT NULL AND confirmee_par IS NOT NULL AND confirmee_le IS NOT NULL))
) ENGINE=InnoDB;

-- Soldes : traitements récurrents et clôture ------------------------------------

-- Trace de l'acquisition mensuelle : un mois ne peut être traité qu'une fois (annee, mois).
CREATE TABLE IF NOT EXISTS traitements_mensuels (
  annee SMALLINT UNSIGNED NOT NULL,
  mois TINYINT UNSIGNED NOT NULL,
  statut ENUM('en_cours','termine','echec') NOT NULL DEFAULT 'en_cours',
  nb_agents INT UNSIGNED NOT NULL DEFAULT 0,
  nb_credits INT UNSIGNED NOT NULL DEFAULT 0,
  debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fin DATETIME NULL,
  erreur TEXT NULL,
  PRIMARY KEY (annee, mois),
  CONSTRAINT ctrl_traitement_mois CHECK (mois BETWEEN 1 AND 12)
) ENGINE=InnoDB;

-- Clôture annuelle (report ou expiration des soldes, selon le paramétrage).
CREATE TABLE IF NOT EXISTS clotures_annuelles (
  annee SMALLINT UNSIGNED NOT NULL,
  statut ENUM('ouverte','simulee','cloturee') NOT NULL DEFAULT 'ouverte',
  nb_agents INT UNSIGNED NOT NULL DEFAULT 0,
  total_reporte DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_expire DECIMAL(10,2) NOT NULL DEFAULT 0,
  parametres_figes JSON NULL,
  cloturee_par BIGINT UNSIGNED NULL,
  cloturee_le DATETIME NULL,
  PRIMARY KEY (annee),
  CONSTRAINT fk_cloture_auteur FOREIGN KEY (cloturee_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_cloture_validation CHECK (statut <> 'cloturee' OR (cloturee_par IS NOT NULL AND cloturee_le IS NOT NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lignes_cloture (
  annee SMALLINT UNSIGNED NOT NULL,
  matricule VARCHAR(20) NOT NULL,
  solde_avant DECIMAL(7,2) NOT NULL,
  jours_reportes DECIMAL(6,2) NOT NULL DEFAULT 0,
  jours_expires DECIMAL(6,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (annee, matricule),
  KEY idx_ligne_cloture_agent (matricule, annee),
  CONSTRAINT fk_ligne_cloture_cloture FOREIGN KEY (annee) REFERENCES clotures_annuelles(annee) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_cloture_solde FOREIGN KEY (matricule, annee) REFERENCES soldes_annuels(matricule, annee) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_ligne_cloture_valeurs CHECK (jours_reportes >= 0 AND jours_expires >= 0)
) ENGINE=InnoDB;

-- Périodes de service : interruptions, suspensions de contrat et reprises d'ancienneté (cahier des charges 4.11).
CREATE TABLE IF NOT EXISTS periodes_service (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NOT NULL,
  type ENUM('service','interruption','suspension_contrat','reprise_anciennete') NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NULL,
  compte_anciennete BOOLEAN NOT NULL DEFAULT TRUE,
  compte_droit_conge BOOLEAN NOT NULL DEFAULT TRUE,
  motif VARCHAR(255) NULL,
  piece_id BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_periode_service_agent (matricule, date_debut, date_fin),
  CONSTRAINT fk_periode_service_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_periode_service_piece FOREIGN KEY (piece_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_periode_service_dates CHECK (date_fin IS NULL OR date_fin >= date_debut)
) ENGINE=InnoDB;

-- Alertes, rapports, GED -------------------------------------------------------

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
) ENGINE=InnoDB;

-- Les 16 rapports standards (R1 à R16), le dossier d'audit (code DOSSIER_AUDIT) et les rapports générés.
CREATE TABLE IF NOT EXISTS definitions_rapports (
  code VARCHAR(30) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  roles_autorises JSON NULL,
  parametres_schema JSON NULL,
  filigrane BOOLEAN NOT NULL DEFAULT TRUE,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rapports_generes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rapport_code VARCHAR(30) NOT NULL,
  parametres JSON NULL,
  -- Reconstitution de l'état des soldes à une date passée (arrêtés de comptes) : voir le modèle de requête en fin de fichier.
  a_la_date DATE NULL,
  format ENUM('pdf','xlsx') NOT NULL,
  fichier_chiffre VARCHAR(255) NOT NULL,
  empreinte CHAR(64) NOT NULL,
  genere_par BIGINT UNSIGNED NOT NULL,
  genere_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rapport_genere_code_date (rapport_code, genere_le),
  KEY idx_rapport_genere_auteur (genere_par, genere_le),
  CONSTRAINT fk_rapport_genere_definition FOREIGN KEY (rapport_code) REFERENCES definitions_rapports(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_rapport_genere_auteur FOREIGN KEY (genere_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- File de traitement OCR des scans (pré-remplissage, rapprochement par matricule).
CREATE TABLE IF NOT EXISTS traitements_ocr (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  piece_id BIGINT UNSIGNED NOT NULL,
  statut ENUM('en_attente','en_cours','termine','echec') NOT NULL DEFAULT 'en_attente',
  champs_extraits JSON NULL,
  confiances JSON NULL,
  matricule_propose VARCHAR(20) NULL,
  demande_numero_propose VARCHAR(30) NULL,
  tentatives TINYINT UNSIGNED NOT NULL DEFAULT 0,
  erreur VARCHAR(255) NULL,
  debut DATETIME NULL,
  fin DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ocr_statut (statut, cree_le),
  KEY idx_ocr_piece (piece_id),
  CONSTRAINT fk_ocr_piece FOREIGN KEY (piece_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ocr_agent FOREIGN KEY (matricule_propose) REFERENCES agents(matricule) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_ocr_demande FOREIGN KEY (demande_numero_propose) REFERENCES demandes_conge(numero) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Durée de conservation par type de pièce (utilisée pour renseigner pieces_jointes.conservation_jusqu_au).
CREATE TABLE IF NOT EXISTS regles_conservation (
  type_piece VARCHAR(40) NOT NULL,
  duree_annees SMALLINT UNSIGNED NOT NULL,
  action_fin ENUM('archiver','detruire','revue') NOT NULL DEFAULT 'revue',
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (type_piece)
) ENGINE=InnoDB;

-- Sécurité et exploitation --------------------------------------------------------

CREATE TABLE IF NOT EXISTS sessions_utilisateur (
  session_id VARCHAR(100) NOT NULL,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  adresse_ip VARCHAR(45) NULL,
  navigateur VARCHAR(255) NULL,
  debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  derniere_activite DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expire_le DATETIME NOT NULL,
  revoquee_le DATETIME NULL,
  revoquee_par BIGINT UNSIGNED NULL,
  PRIMARY KEY (session_id),
  KEY idx_session_utilisateur (utilisateur_id, expire_le),
  CONSTRAINT fk_session_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_session_revocateur FOREIGN KEY (revoquee_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tentatives_connexion (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifiant VARCHAR(60) NOT NULL,
  utilisateur_id BIGINT UNSIGNED NULL,
  adresse_ip VARCHAR(45) NULL,
  succes BOOLEAN NOT NULL,
  motif VARCHAR(60) NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tentative_identifiant_date (identifiant, cree_le),
  KEY idx_tentative_ip_date (adresse_ip, cree_le),
  CONSTRAINT fk_tentative_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS codes_secours_2fa (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  empreinte_code VARCHAR(255) NOT NULL,
  utilise_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_code_secours_utilisateur (utilisateur_id, utilise_le),
  CONSTRAINT fk_code_secours_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Accès de l'auditeur / commissaire aux comptes : lecture seule, limité dans le temps et dans le périmètre.
CREATE TABLE IF NOT EXISTS acces_auditeur (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  perimetre JSON NOT NULL,
  motif VARCHAR(255) NOT NULL,
  accorde_par BIGINT UNSIGNED NOT NULL,
  revoque_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_acces_auditeur_dates (utilisateur_id, date_debut, date_fin),
  CONSTRAINT fk_acces_auditeur_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_acces_auditeur_auteur FOREIGN KEY (accorde_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_acces_auditeur_dates CHECK (date_fin >= date_debut)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sauvegardes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type ENUM('complete','incrementale') NOT NULL,
  debut DATETIME NOT NULL,
  fin DATETIME NULL,
  taille_octets BIGINT UNSIGNED NULL,
  statut ENUM('en_cours','reussie','echec') NOT NULL DEFAULT 'en_cours',
  chemin VARCHAR(255) NULL,
  empreinte CHAR(64) NULL,
  test_restauration_le DATETIME NULL,
  test_restauration_ok BOOLEAN NULL,
  PRIMARY KEY (id),
  KEY idx_sauvegarde_date (debut, statut),
  CONSTRAINT ctrl_sauvegarde_dates CHECK (fin IS NULL OR fin >= debut)
) ENGINE=InnoDB;

-- Tâches planifiées (acquisition mensuelle, imputation des départs, alertes...) : dernière exécution et prochaine échéance.
CREATE TABLE IF NOT EXISTS taches_planifiees (
  code VARCHAR(50) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  frequence VARCHAR(60) NOT NULL,
  derniere_execution DATETIME NULL,
  dernier_statut ENUM('succes','echec','en_cours') NULL,
  dernier_message VARCHAR(255) NULL,
  prochaine_execution DATETIME NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (code)
) ENGINE=InnoDB;

-- Clés étrangères différées pour les relations cycliques du modèle.
ALTER TABLE utilisateurs
  ADD CONSTRAINT fk_utilisateur_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE parametres
  ADD CONSTRAINT fk_parametre_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  ADD CONSTRAINT fk_parametre_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT;

ALTER TABLE enfants
  ADD CONSTRAINT fk_enfant_justificatif FOREIGN KEY (justificatif_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT;

ALTER TABLE derogations
  ADD CONSTRAINT fk_derogation_piece FOREIGN KEY (piece_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT;

ALTER TABLE demandes_conge
  ADD CONSTRAINT fk_demande_ligne_plan FOREIGN KEY (ligne_plan_id) REFERENCES lignes_plan(id) ON DELETE RESTRICT,
  ADD CONSTRAINT fk_demande_conge_collectif FOREIGN KEY (conge_collectif_id) REFERENCES conges_collectifs(id) ON DELETE RESTRICT;

ALTER TABLE lignes_plan
  ADD CONSTRAINT fk_ligne_plan_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE sorties_agent
  ADD CONSTRAINT fk_sortie_piece FOREIGN KEY (piece_justificative_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT;

ALTER TABLE tableaux_mensuels
  ADD CONSTRAINT fk_tableau_lot FOREIGN KEY (lot_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT;

ALTER TABLE ecarts_ouverture
  ADD CONSTRAINT fk_ecart_ouverture_importation FOREIGN KEY (importation_id) REFERENCES importations(id) ON DELETE RESTRICT;

-- ============================================================================
-- Données de départ (modifiables par l'administrateur ou le DRH)
-- ============================================================================

-- Rôles issus de la matrice du cahier des charges.
INSERT INTO roles (code, libelle, actif) VALUES
  ('administrateur', 'Administrateur', TRUE),
  ('gestionnaire', 'Gestionnaire des congés', TRUE),
  ('chef_service', 'Chef de service', TRUE),
  ('drh', 'Direction des ressources humaines', TRUE),
  ('paie', 'Paie', TRUE),
  ('auditeur', 'Auditeur', TRUE),
  ('direction', 'Direction', TRUE)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle), actif = TRUE;

-- Les 4 zones d'affectation : renommer les libellés selon la réalité de l'entreprise (les codes peuvent aussi être changés).
INSERT INTO zones_affectation (code, libelle, ordre_affichage) VALUES
  ('Z1', 'Zone 1', 1), ('Z2', 'Zone 2', 2), ('Z3', 'Zone 3', 3), ('Z4', 'Zone 4', 4)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

INSERT INTO types_contrat (code, libelle, a_date_fin) VALUES
  ('CDI', 'Contrat à durée indéterminée', FALSE),
  ('CDD', 'Contrat à durée déterminée', TRUE)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

-- Types de congé (liste du cahier des charges). Les règles marquées [À VALIDER] (effet sur l'acquisition, plafonds, pièces) sont à confirmer par le DRH.
INSERT INTO types_conge (code, libelle, decompte, deduit_du_solde, effet_acquisition, ordre_affichage) VALUES
  ('conge_annuel', 'Congé annuel payé', 'ouvrables', TRUE, 'maintient', 1),
  ('maternite', 'Congé de maternité', 'calendaires', FALSE, 'maintient', 2),
  ('maladie', 'Congé maladie', 'calendaires', FALSE, 'maintient', 3),
  ('permission', 'Permission exceptionnelle', 'ouvrables', FALSE, 'maintient', 4),
  ('sans_solde', 'Congé sans solde', 'calendaires', FALSE, 'suspend', 5),
  ('convenance', 'Congé de convenance personnelle', 'ouvrables', FALSE, 'suspend', 6),
  ('formation', 'Congé de formation', 'ouvrables', FALSE, 'maintient', 7)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

-- Catalogue des droits et PROPOSITION d'attribution par rôle (à valider avec la DRH).
INSERT INTO droits (code, libelle, module) VALUES
  ('agents.voir', 'Consulter les fiches agents', 'agents'),
  ('agents.modifier', 'Créer ou modifier une fiche agent', 'agents'),
  ('agents.importer', 'Importer le personnel', 'agents'),
  ('soldes.voir', 'Consulter les soldes', 'soldes'),
  ('soldes.corriger', 'Proposer une correction de solde', 'soldes'),
  ('soldes.valider_correction', 'Valider une correction de solde', 'soldes'),
  ('soldes.cloturer', 'Clôturer l''exercice', 'soldes'),
  ('demandes.saisir', 'Saisir une demande de congé', 'demandes'),
  ('demandes.viser', 'Viser une demande (niveau 1)', 'demandes'),
  ('demandes.approuver', 'Approuver ou refuser une demande (DRH)', 'demandes'),
  ('demandes.annuler', 'Annuler ou interrompre un congé', 'demandes'),
  ('derogations.accorder', 'Accorder une dérogation', 'demandes'),
  ('calendrier.voir', 'Consulter le calendrier des absences', 'calendrier'),
  ('calendrier.gerer', 'Gérer jours fériés, périodes bloquées, effectifs minimaux', 'calendrier'),
  ('plans.gerer', 'Gérer la planification pluriannuelle', 'planification'),
  ('plans.valider', 'Valider un plan', 'planification'),
  ('documents.generer', 'Générer les documents officiels', 'documents'),
  ('ged.deposer', 'Déposer et vérifier des scans', 'ged'),
  ('ged.voir_medical', 'Voir les pièces médicales', 'ged'),
  ('sorties.gerer', 'Gérer les sorties d''agents', 'sorties'),
  ('paie.lots_voir', 'Consulter et télécharger les lots Paie', 'paie'),
  ('paie.lots_traiter', 'Marquer un lot traité ou signaler une ligne', 'paie'),
  ('paie.lots_valider', 'Valider et verrouiller un lot', 'paie'),
  ('rapports.voir', 'Consulter les rapports', 'rapports'),
  ('rapports.exporter', 'Exporter les rapports', 'rapports'),
  ('audit.consulter', 'Consulter le journal d''audit', 'audit'),
  ('utilisateurs.gerer', 'Gérer comptes et rôles', 'administration'),
  ('roles.cumul', 'Autoriser un cumul de rôles', 'administration'),
  ('parametres.modifier', 'Modifier les paramètres', 'administration'),
  ('parametres.valider', 'Valider les paramètres', 'administration'),
  ('systeme.gerer', 'Sauvegardes, maintenance, journal technique', 'administration')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

INSERT IGNORE INTO droit_role (role_code, droit_code)
SELECT 'drh', code FROM droits WHERE code NOT IN ('utilisateurs.gerer','systeme.gerer','paie.lots_traiter','demandes.saisir','paie.lots_voir');
INSERT IGNORE INTO droit_role (role_code, droit_code)
SELECT 'gestionnaire', code FROM droits WHERE code IN ('agents.voir','agents.modifier','agents.importer','soldes.voir','soldes.corriger','demandes.saisir','demandes.annuler','calendrier.voir','plans.gerer','documents.generer','ged.deposer','sorties.gerer','rapports.voir','rapports.exporter');
INSERT IGNORE INTO droit_role (role_code, droit_code)
SELECT 'chef_service', code FROM droits WHERE code IN ('agents.voir','soldes.voir','demandes.viser','calendrier.voir','plans.gerer','rapports.voir');
INSERT IGNORE INTO droit_role (role_code, droit_code)
SELECT 'paie', code FROM droits WHERE code IN ('paie.lots_voir','paie.lots_traiter','rapports.voir');
INSERT IGNORE INTO droit_role (role_code, droit_code)
SELECT 'direction', code FROM droits WHERE code IN ('agents.voir','soldes.voir','calendrier.voir','plans.valider','rapports.voir','rapports.exporter');
INSERT IGNORE INTO droit_role (role_code, droit_code)
SELECT 'auditeur', code FROM droits WHERE code IN ('agents.voir','soldes.voir','calendrier.voir','rapports.voir','rapports.exporter','audit.consulter');
INSERT IGNORE INTO droit_role (role_code, droit_code)
SELECT 'administrateur', code FROM droits WHERE code IN ('utilisateurs.gerer','systeme.gerer','parametres.modifier','audit.consulter');

INSERT INTO taches_planifiees (code, libelle, frequence) VALUES
  ('acquisition_mensuelle', 'Crédit mensuel des jours acquis et des majorations', 'mensuelle'),
  ('imputation_departs', 'Déduction des jours à la date de départ en congé', 'quotidienne'),
  ('suivi_reprises', 'Détection des reprises en retard et relances', 'quotidienne'),
  ('rappel_maternite', 'Rappels d''échéance des congés de maternité', 'quotidienne'),
  ('alertes_soldes', 'Alertes de soldes élevés ou à vérifier', 'hebdomadaire'),
  ('conservation_pieces', 'Revue des pièces arrivées en fin de conservation', 'mensuelle'),
  ('purge_sessions', 'Purge des sessions expirées', 'quotidienne'),
  ('sauvegarde', 'Sauvegarde de la base et des pièces', 'quotidienne'),
  ('controle_soldes', 'Contrôle de cohérence journal / projection des soldes', 'quotidienne')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

-- Les règles légales et conventionnelles non arbitrées restent à saisir et valider dans parametres (aucune valeur imposée ici).
-- Les jours fériés (modeles_jours_feries, jours_feries) sont saisis par le DRH : aucune date n'est préremplie.
-- Les montants de paie sont hors périmètre : les exports ne stockent que des jours et dates.

-- ============================================================================
-- Vues de contrôle et de suivi
-- ============================================================================

-- Dernière reprise de congé annuel d'un agent : valeur d'ouverture (migration) ou dernière reprise réelle, la plus récente.
CREATE OR REPLACE VIEW v_derniere_reprise AS
SELECT a.matricule,
       CASE
         WHEN d.derniere_reprise IS NULL THEN a.date_derniere_reprise_ouverture
         WHEN a.date_derniere_reprise_ouverture IS NULL THEN d.derniere_reprise
         ELSE GREATEST(d.derniere_reprise, a.date_derniere_reprise_ouverture)
       END AS date_derniere_reprise
FROM agents a
LEFT JOIN (
  SELECT dc.matricule, MAX(COALESCE(dc.date_reprise_reelle, dc.date_reprise_prevue)) AS derniere_reprise
  FROM demandes_conge dc
  JOIN types_conge t ON t.code = dc.type_conge_code
  WHERE t.deduit_du_solde = TRUE AND dc.supprime = FALSE AND dc.statut IN ('reprise_constatee','cloturee')
  GROUP BY dc.matricule
) d ON d.matricule = a.matricule;

-- Solde disponible par agent et par année.
CREATE OR REPLACE VIEW v_solde_disponible AS
SELECT s.matricule, s.annee, s.fiabilite,
       (s.reporte_entrant + s.acquis + s.jours_anciennete + s.jours_enfants) AS total_droits,
       s.consomme, s.reserve, s.expire,
       (s.reporte_entrant + s.acquis + s.jours_anciennete + s.jours_enfants - s.consomme - s.reserve - s.expire) AS solde_disponible
FROM soldes_annuels s;

-- Contrôle des soldes : le journal (mouvements_solde) fait référence ; soldes_annuels n'est qu'une projection.
--   ecart_journal    : doit toujours valoir 0 (somme des mouvements = dernier solde_apres)
--   ecart_projection : différence entre le journal et la projection de soldes_annuels ; à analyser si différent de 0
CREATE OR REPLACE VIEW v_controle_soldes AS
SELECT s.matricule, s.annee,
       COALESCE(m.somme_mouvements, 0) AS somme_mouvements,
       d.solde_apres AS solde_dernier_mouvement,
       COALESCE(m.somme_mouvements, 0) - COALESCE(d.solde_apres, 0) AS ecart_journal,
       (s.reporte_entrant + s.acquis + s.jours_anciennete + s.jours_enfants - s.consomme - s.reserve - s.expire) AS solde_projection,
       COALESCE(m.somme_mouvements, 0) - (s.reporte_entrant + s.acquis + s.jours_anciennete + s.jours_enfants - s.consomme - s.reserve - s.expire) AS ecart_projection
FROM soldes_annuels s
LEFT JOIN (
  SELECT matricule, annee, SUM(jours) AS somme_mouvements, MAX(ordre) AS dernier_ordre
  FROM mouvements_solde
  GROUP BY matricule, annee
) m ON m.matricule = s.matricule AND m.annee = s.annee
LEFT JOIN mouvements_solde d ON d.matricule = m.matricule AND d.annee = m.annee AND d.ordre = m.dernier_ordre;

-- Agents en congé aujourd'hui (calendrier des absences, par unité et par zone).
CREATE OR REPLACE VIEW v_agents_en_conge AS
SELECT dc.numero, dc.matricule, a.nom, a.prenoms, a.unite_code, a.zone_code,
       dc.type_conge_code, dc.date_debut, dc.date_fin, dc.date_reprise_prevue
FROM demandes_conge dc
JOIN agents a ON a.matricule = dc.matricule
WHERE dc.supprime = FALSE
  AND dc.statut IN ('approuvee','en_cours')
  AND CURDATE() BETWEEN dc.date_debut AND dc.date_fin;

-- Reprises attendues ou en retard (suivi des reprises).
CREATE OR REPLACE VIEW v_reprises_a_suivre AS
SELECT dc.numero, dc.matricule, a.unite_code, a.zone_code, dc.date_reprise_prevue,
       GREATEST(DATEDIFF(CURDATE(), dc.date_reprise_prevue), 0) AS jours_de_retard
FROM demandes_conge dc
JOIN agents a ON a.matricule = dc.matricule
WHERE dc.supprime = FALSE
  AND dc.statut IN ('en_cours','approuvee')
  AND dc.date_reprise_reelle IS NULL
  AND dc.date_reprise_prevue <= DATE_ADD(CURDATE(), INTERVAL 7 DAY);

-- Reconstitution de l'état des soldes à une date passée (arrêtés de comptes) : modèle de requête (remplacer :date).
--   SELECT matricule, annee, SUM(jours) AS solde_a_la_date
--     FROM mouvements_solde WHERE date_effet <= :date GROUP BY matricule, annee;

-- ============================================================================
-- Déclencheurs (règles que de simples contraintes ne peuvent pas porter)
-- ============================================================================
DELIMITER $$

-- Journal des soldes : le serveur attribue lui-même l'ordre et le solde cumulé.
-- Si deux écritures simultanées prennent le même ordre, la seconde échoue (clé unique) : l'application recommence.
DROP TRIGGER IF EXISTS declencheur_mouvement_calcul$$
CREATE TRIGGER declencheur_mouvement_calcul BEFORE INSERT ON mouvements_solde FOR EACH ROW
BEGIN
  DECLARE v_ordre INT UNSIGNED DEFAULT NULL;
  DECLARE v_solde DECIMAL(7,2) DEFAULT NULL;
  SELECT ordre, solde_apres INTO v_ordre, v_solde
    FROM mouvements_solde
   WHERE matricule = NEW.matricule AND annee = NEW.annee
   ORDER BY ordre DESC LIMIT 1;
  SET NEW.ordre = IFNULL(v_ordre, 0) + 1;
  SET NEW.solde_apres = IFNULL(v_solde, 0) + NEW.jours;
END$$

-- Le journal des soldes et le journal d'audit ne se modifient ni ne se suppriment jamais.
DROP TRIGGER IF EXISTS declencheur_mouvement_immuable_modif$$
CREATE TRIGGER declencheur_mouvement_immuable_modif BEFORE UPDATE ON mouvements_solde FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal des soldes : un mouvement ne se modifie pas, il se corrige par un nouveau mouvement';
END$$

DROP TRIGGER IF EXISTS declencheur_mouvement_immuable_suppr$$
CREATE TRIGGER declencheur_mouvement_immuable_suppr BEFORE DELETE ON mouvements_solde FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal des soldes : un mouvement ne se supprime pas';
END$$

DROP TRIGGER IF EXISTS declencheur_audit_immuable_modif$$
CREATE TRIGGER declencheur_audit_immuable_modif BEFORE UPDATE ON journal_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal d''audit : modification interdite';
END$$

DROP TRIGGER IF EXISTS declencheur_audit_immuable_suppr$$
CREATE TRIGGER declencheur_audit_immuable_suppr BEFORE DELETE ON journal_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal d''audit : suppression interdite';
END$$

-- Contrôles sur chaque demande : l'intérimaire n'est pas l'agent lui-même ; un agent n'a pas deux congés qui se chevauchent (hors brouillons, dossiers incomplets, refus, annulations, interruptions).
-- Les congés importés de l'historique (avant_application) ne sont pas contrôlés à l'écriture : l'importation les contrôle.
-- Pour éviter deux saisies simultanées, l'application verrouille d'abord la fiche de l'agent (SELECT ... FOR UPDATE).
DROP TRIGGER IF EXISTS declencheur_demande_chevauchement_ajout$$
CREATE TRIGGER declencheur_demande_chevauchement_ajout BEFORE INSERT ON demandes_conge FOR EACH ROW
BEGIN
  IF NEW.interimaire_matricule IS NOT NULL AND NEW.interimaire_matricule = NEW.matricule THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''intérimaire ne peut pas être l''agent lui-même';
  END IF;
  IF NEW.supprime = FALSE AND NEW.avant_application = FALSE
     AND NEW.statut IN ('attente_n1','attente_drh','approuvee','en_cours','reprise_constatee','cloturee')
     AND EXISTS (
       SELECT 1 FROM demandes_conge d
        WHERE d.matricule = NEW.matricule AND d.supprime = FALSE
          AND d.statut IN ('attente_n1','attente_drh','approuvee','en_cours','reprise_constatee','cloturee')
          AND d.date_debut <= NEW.date_fin AND d.date_fin >= NEW.date_debut)
  THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chevauchement avec un autre congé du même agent';
  END IF;
END$$

DROP TRIGGER IF EXISTS declencheur_demande_chevauchement_modif$$
CREATE TRIGGER declencheur_demande_chevauchement_modif BEFORE UPDATE ON demandes_conge FOR EACH ROW
BEGIN
  IF NEW.interimaire_matricule IS NOT NULL AND NEW.interimaire_matricule = NEW.matricule THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'L''intérimaire ne peut pas être l''agent lui-même';
  END IF;
  IF NEW.supprime = FALSE AND NEW.avant_application = FALSE
     AND NEW.statut IN ('attente_n1','attente_drh','approuvee','en_cours','reprise_constatee','cloturee')
     AND EXISTS (
       SELECT 1 FROM demandes_conge d
        WHERE d.matricule = NEW.matricule AND d.supprime = FALSE AND d.numero <> NEW.numero
          AND d.statut IN ('attente_n1','attente_drh','approuvee','en_cours','reprise_constatee','cloturee')
          AND d.date_debut <= NEW.date_fin AND d.date_fin >= NEW.date_debut)
  THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chevauchement avec un autre congé du même agent';
  END IF;
END$$

-- Séparation des tâches : celui qui a saisi la demande, son délégant, ou l'agent concerné lui-même ne peuvent pas la valider ni l'approuver.
DROP TRIGGER IF EXISTS declencheur_validation_separation$$
CREATE TRIGGER declencheur_validation_separation BEFORE INSERT ON validations FOR EACH ROW
BEGIN
  DECLARE v_createur BIGINT UNSIGNED DEFAULT NULL;
  DECLARE v_matricule_demande VARCHAR(20) DEFAULT NULL;
  DECLARE v_matricule_auteur VARCHAR(20) DEFAULT NULL;
  IF NEW.decision IN ('valide','approuve') THEN
    SELECT cree_par, matricule INTO v_createur, v_matricule_demande FROM demandes_conge WHERE numero = NEW.demande_numero;
    SELECT matricule INTO v_matricule_auteur FROM utilisateurs WHERE id = NEW.auteur_id;
    IF NEW.auteur_id = v_createur
       OR NEW.par_delegation_de = v_createur
       OR (v_matricule_auteur IS NOT NULL AND v_matricule_auteur = v_matricule_demande)
    THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Séparation des tâches : la même personne ne peut pas saisir et valider ou approuver';
    END IF;
  END IF;
END$$

-- Lot d'export verrouillé : après validation, ses références ne changent plus (toute correction passe par un lot rectificatif).
DROP TRIGGER IF EXISTS declencheur_lot_verrouille$$
CREATE TRIGGER declencheur_lot_verrouille BEFORE UPDATE ON lots_exportation FOR EACH ROW
BEGIN
  IF OLD.statut <> 'brouillon'
     AND NOT (NEW.numero <=> OLD.numero AND NEW.periode <=> OLD.periode AND NEW.empreinte <=> OLD.empreinte
              AND NEW.tableau_id <=> OLD.tableau_id AND NEW.gabarit_id <=> OLD.gabarit_id AND NEW.type_exportation <=> OLD.type_exportation)
  THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : créer un lot rectificatif';
  END IF;
END$$

DROP TRIGGER IF EXISTS declencheur_lignes_lot_ajout$$
CREATE TRIGGER declencheur_lignes_lot_ajout BEFORE INSERT ON lignes_exportation FOR EACH ROW
BEGIN
  IF (SELECT statut FROM lots_exportation WHERE id = NEW.lot_id) <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : impossible d''ajouter une ligne';
  END IF;
END$$

DROP TRIGGER IF EXISTS declencheur_lignes_lot_suppr$$
CREATE TRIGGER declencheur_lignes_lot_suppr BEFORE DELETE ON lignes_exportation FOR EACH ROW
BEGIN
  IF (SELECT statut FROM lots_exportation WHERE id = OLD.lot_id) <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : impossible de supprimer une ligne';
  END IF;
END$$

-- Seul le signalement d'une ligne par la Paie reste possible sur un lot verrouillé.
DROP TRIGGER IF EXISTS declencheur_lignes_lot_modif$$
CREATE TRIGGER declencheur_lignes_lot_modif BEFORE UPDATE ON lignes_exportation FOR EACH ROW
BEGIN
  IF (SELECT statut FROM lots_exportation WHERE id = OLD.lot_id) <> 'brouillon'
     AND NOT (NEW.lot_id <=> OLD.lot_id AND NEW.matricule <=> OLD.matricule AND NEW.demande_numero <=> OLD.demande_numero
              AND NEW.type_conge <=> OLD.type_conge AND NEW.date_debut <=> OLD.date_debut AND NEW.date_fin <=> OLD.date_fin AND NEW.jours <=> OLD.jours)
  THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : seule la Paie peut signaler une ligne';
  END IF;
END$$

DELIMITER ;
