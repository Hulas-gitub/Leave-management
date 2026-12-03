<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Clés étrangères différées pour les relations cycliques
        DB::unprepared(<<<'SQL'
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
SQL
        );

        // 2. Vues de contrôle et de suivi
        DB::unprepared(<<<'SQL'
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

CREATE OR REPLACE VIEW v_solde_disponible AS
SELECT s.matricule, s.annee, s.fiabilite,
       (s.reporte_entrant + s.acquis + s.jours_anciennete + s.jours_enfants) AS total_droits,
       s.consomme, s.reserve, s.expire,
       (s.reporte_entrant + s.acquis + s.jours_anciennete + s.jours_enfants - s.consomme - s.reserve - s.expire) AS solde_disponible
FROM soldes_annuels s;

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

CREATE OR REPLACE VIEW v_agents_en_conge AS
SELECT dc.numero, dc.matricule, a.nom, a.prenoms, a.unite_code, a.zone_code,
       dc.type_conge_code, dc.date_debut, dc.date_fin, dc.date_reprise_prevue
FROM demandes_conge dc
JOIN agents a ON a.matricule = dc.matricule
WHERE dc.supprime = FALSE
  AND dc.statut IN ('approuvee','en_cours')
  AND CURDATE() BETWEEN dc.date_debut AND dc.date_fin;

CREATE OR REPLACE VIEW v_reprises_a_suivre AS
SELECT dc.numero, dc.matricule, a.unite_code, a.zone_code, dc.date_reprise_prevue,
       GREATEST(DATEDIFF(CURDATE(), dc.date_reprise_prevue), 0) AS jours_de_retard
FROM demandes_conge dc
JOIN agents a ON a.matricule = dc.matricule
WHERE dc.supprime = FALSE
  AND dc.statut IN ('en_cours','approuvee')
  AND dc.date_reprise_reelle IS NULL
  AND dc.date_reprise_prevue <= DATE_ADD(CURDATE(), INTERVAL 7 DAY);
SQL
        );

        // 3. Déclencheurs (12 triggers métier) — chacun exécuté individuellement sans DELIMITER
        $triggers = [
            "DROP TRIGGER IF EXISTS declencheur_mouvement_calcul",
            <<<'SQL'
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
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_mouvement_immuable_modif",
            <<<'SQL'
CREATE TRIGGER declencheur_mouvement_immuable_modif BEFORE UPDATE ON mouvements_solde FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal des soldes : un mouvement ne se modifie pas, il se corrige par un nouveau mouvement';
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_mouvement_immuable_suppr",
            <<<'SQL'
CREATE TRIGGER declencheur_mouvement_immuable_suppr BEFORE DELETE ON mouvements_solde FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal des soldes : un mouvement ne se supprime pas';
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_audit_immuable_modif",
            <<<'SQL'
CREATE TRIGGER declencheur_audit_immuable_modif BEFORE UPDATE ON journal_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal d''audit : modification interdite';
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_audit_immuable_suppr",
            <<<'SQL'
CREATE TRIGGER declencheur_audit_immuable_suppr BEFORE DELETE ON journal_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal d''audit : suppression interdite';
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_demande_chevauchement_ajout",
            <<<'SQL'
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
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_demande_chevauchement_modif",
            <<<'SQL'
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
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_validation_separation",
            <<<'SQL'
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
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_lot_verrouille",
            <<<'SQL'
CREATE TRIGGER declencheur_lot_verrouille BEFORE UPDATE ON lots_exportation FOR EACH ROW
BEGIN
  IF OLD.statut <> 'brouillon'
     AND NOT (NEW.numero <=> OLD.numero AND NEW.periode <=> OLD.periode AND NEW.empreinte <=> OLD.empreinte
              AND NEW.tableau_id <=> OLD.tableau_id AND NEW.gabarit_id <=> OLD.gabarit_id AND NEW.type_exportation <=> OLD.type_exportation)
  THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : créer un lot rectificatif';
  END IF;
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_lignes_lot_ajout",
            <<<'SQL'
CREATE TRIGGER declencheur_lignes_lot_ajout BEFORE INSERT ON lignes_exportation FOR EACH ROW
BEGIN
  IF (SELECT statut FROM lots_exportation WHERE id = NEW.lot_id) <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : impossible d''ajouter une ligne';
  END IF;
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_lignes_lot_suppr",
            <<<'SQL'
CREATE TRIGGER declencheur_lignes_lot_suppr BEFORE DELETE ON lignes_exportation FOR EACH ROW
BEGIN
  IF (SELECT statut FROM lots_exportation WHERE id = OLD.lot_id) <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : impossible de supprimer une ligne';
  END IF;
END
SQL,
            "DROP TRIGGER IF EXISTS declencheur_lignes_lot_modif",
            <<<'SQL'
CREATE TRIGGER declencheur_lignes_lot_modif BEFORE UPDATE ON lignes_exportation FOR EACH ROW
BEGIN
  IF (SELECT statut FROM lots_exportation WHERE id = OLD.lot_id) <> 'brouillon'
     AND NOT (NEW.lot_id <=> OLD.lot_id AND NEW.matricule <=> OLD.matricule AND NEW.demande_numero <=> OLD.demande_numero
              AND NEW.type_conge <=> OLD.type_conge AND NEW.date_debut <=> OLD.date_debut AND NEW.date_fin <=> OLD.date_fin AND NEW.jours <=> OLD.jours)
  THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lot verrouillé : seule la Paie peut signaler une ligne';
  END IF;
END
SQL,
        ];

        foreach ($triggers as $statement) {
            DB::unprepared($statement);
        }
    }

    public function down(): void
    {
        $drops = [
            'DROP TRIGGER IF EXISTS declencheur_lignes_lot_modif',
            'DROP TRIGGER IF EXISTS declencheur_lignes_lot_suppr',
            'DROP TRIGGER IF EXISTS declencheur_lignes_lot_ajout',
            'DROP TRIGGER IF EXISTS declencheur_lot_verrouille',
            'DROP TRIGGER IF EXISTS declencheur_validation_separation',
            'DROP TRIGGER IF EXISTS declencheur_demande_chevauchement_modif',
            'DROP TRIGGER IF EXISTS declencheur_demande_chevauchement_ajout',
            'DROP TRIGGER IF EXISTS declencheur_audit_immuable_suppr',
            'DROP TRIGGER IF EXISTS declencheur_audit_immuable_modif',
            'DROP TRIGGER IF EXISTS declencheur_mouvement_immuable_suppr',
            'DROP TRIGGER IF EXISTS declencheur_mouvement_immuable_modif',
            'DROP TRIGGER IF EXISTS declencheur_mouvement_calcul',
            'DROP VIEW IF EXISTS v_reprises_a_suivre',
            'DROP VIEW IF EXISTS v_agents_en_conge',
            'DROP VIEW IF EXISTS v_controle_soldes',
            'DROP VIEW IF EXISTS v_solde_disponible',
            'DROP VIEW IF EXISTS v_derniere_reprise',
        ];

        foreach ($drops as $stmt) {
            DB::unprepared($stmt);
        }

        DB::unprepared(<<<'SQL'
ALTER TABLE ecarts_ouverture DROP FOREIGN KEY fk_ecart_ouverture_importation;
ALTER TABLE tableaux_mensuels DROP FOREIGN KEY fk_tableau_lot;
ALTER TABLE sorties_agent DROP FOREIGN KEY fk_sortie_piece;
ALTER TABLE lignes_plan DROP FOREIGN KEY fk_ligne_plan_demande;
ALTER TABLE demandes_conge DROP FOREIGN KEY fk_demande_conge_collectif, DROP FOREIGN KEY fk_demande_ligne_plan;
ALTER TABLE derogations DROP FOREIGN KEY fk_derogation_piece;
ALTER TABLE enfants DROP FOREIGN KEY fk_enfant_justificatif;
ALTER TABLE parametres DROP FOREIGN KEY fk_parametre_validateur, DROP FOREIGN KEY fk_parametre_createur;
ALTER TABLE utilisateurs DROP FOREIGN KEY fk_utilisateur_agent;
SQL
        );
    }
};
