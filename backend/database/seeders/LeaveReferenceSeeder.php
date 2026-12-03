<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LeaveReferenceSeeder extends Seeder
{
    /**
     * Données de référence initiales issues du cahier des charges LEAVE.
     */
    public function run(): void
    {
        DB::unprepared(<<<'SQL'
INSERT INTO roles (code, libelle, actif) VALUES
  ('administrateur', 'Administrateur', TRUE),
  ('gestionnaire', 'Gestionnaire des congés', TRUE),
  ('chef_service', 'Chef de service', TRUE),
  ('drh', 'Direction des ressources humaines', TRUE),
  ('paie', 'Paie', TRUE),
  ('auditeur', 'Auditeur', TRUE),
  ('direction', 'Direction', TRUE)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle), actif = TRUE;

INSERT INTO zones_affectation (code, libelle, ordre_affichage) VALUES
  ('Z1', 'Zone 1', 1),
  ('Z2', 'Zone 2', 2),
  ('Z3', 'Zone 3', 3),
  ('Z4', 'Zone 4', 4)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

INSERT INTO types_contrat (code, libelle, a_date_fin) VALUES
  ('CDI', 'Contrat à durée indéterminée', FALSE),
  ('CDD', 'Contrat à durée déterminée', TRUE)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

INSERT INTO types_conge (code, libelle, decompte, deduit_du_solde, effet_acquisition, ordre_affichage) VALUES
  ('conge_annuel', 'Congé annuel payé', 'ouvrables', TRUE, 'maintient', 1),
  ('maternite', 'Congé de maternité', 'calendaires', FALSE, 'maintient', 2),
  ('maladie', 'Congé maladie', 'calendaires', FALSE, 'maintient', 3),
  ('permission', 'Permission exceptionnelle', 'ouvrables', FALSE, 'maintient', 4),
  ('sans_solde', 'Congé sans solde', 'calendaires', FALSE, 'suspend', 5),
  ('convenance', 'Congé de convenance personnelle', 'ouvrables', FALSE, 'suspend', 6),
  ('formation', 'Congé de formation', 'ouvrables', FALSE, 'maintient', 7)
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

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
SQL
        );
    }
}
