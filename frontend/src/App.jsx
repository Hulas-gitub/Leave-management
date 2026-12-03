import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { ToastProvider } from '@/Component/ToastProvider';
import { LeaveProvider } from '@/utils/LeaveContext';
import NavigationLayout from '@/Component/Sidebar';
import Connexion from '@/Auth/Connexion';
import NouveauMotDePasse from '@/Auth/NouveauMotDePasse';
import Guide from '@/Component/Guide';
import Profil from '@/profil/ProfilePage';

// Admin
import VueGlobaleAdmin from '@/Navigation/Admin/VueGlobale';
import UtilisateursAdmin from '@/Navigation/Admin/Utilisateurs';
import OrganisationAdmin from '@/Navigation/Admin/Organisation';
import SessionsAdmin from '@/Navigation/Admin/Sessions';
import JoursFeriesAdmin from '@/Navigation/Admin/JoursFeries';
import ParametresAdmin from '@/Navigation/Admin/Parametres';
import JournalAuditAdmin from '@/Navigation/Admin/JournalAudit';

// Gestionnaire des congés
import VueGlobaleGestionnaire from '@/Navigation/GestionnaireConge/VueGlobale';
import DemandesCongeGestionnaire from '@/Navigation/GestionnaireConge/DemandesConge';
import AgentsGestionnaire from '@/Navigation/GestionnaireConge/Agents';
import ImportPersonnelGestionnaire from '@/Navigation/GestionnaireConge/ImportPersonnel';
import CalendrierAbsencesGestionnaire from '@/Navigation/GestionnaireConge/CalendrierAbsences';
import JoursFeriesGestionnaire from '@/Navigation/GestionnaireConge/JoursFeries';
import DocumentsGestionnaire from '@/Navigation/GestionnaireConge/Documents';
import PreparationPaieGestionnaire from '@/Navigation/GestionnaireConge/PreparationPaie';
import PlanPluriannuelGestionnaire from '@/Navigation/GestionnaireConge/PlanPluriannuel';
import SuiviReprisesGestionnaire from '@/Navigation/GestionnaireConge/SuiviReprises';
import SortieAgentGestionnaire from '@/Navigation/GestionnaireConge/SortieAgent';
import CongesCollectifsGestionnaire from '@/Navigation/GestionnaireConge/CongesCollectifs';

// DRH
import VueGlobaleDRH from '@/Navigation/DRH/VueGlobale';
import DemandesCongeDRH from '@/Navigation/DRH/DemandesConge';
import ValidationsDRH from '@/Navigation/DRH/Validations';
import AgentsDRH from '@/Navigation/DRH/Agents';
import ImportPersonnelDRH from '@/Navigation/DRH/ImportPersonnel';
import CalendrierAbsencesDRH from '@/Navigation/DRH/CalendrierAbsences';
import JoursFeriesDRH from '@/Navigation/DRH/JoursFeries';
import ClotureAnnuelleDRH from '@/Navigation/DRH/ClotureAnnuelle';
import PlanPluriannuelDRH from '@/Navigation/DRH/PlanPluriannuel';
import DocumentsPaieDRH from '@/Navigation/DRH/DocumentsPaie';
import AnalysesRapportsDRH from '@/Navigation/DRH/AnalysesRapports';
import JournalAuditDRH from '@/Navigation/DRH/JournalAudit';
import SuiviReprisesDRH from '@/Navigation/DRH/SuiviReprises';
import SortieAgentDRH from '@/Navigation/DRH/SortieAgent';
import CongesCollectifsDRH from '@/Navigation/DRH/CongesCollectifs';

// Chef de service
import VueGlobaleChef from '@/Navigation/ChefDeService/VueGlobale';
import ValidationsChef from '@/Navigation/ChefDeService/Validations';
import DemandesCongeChef from '@/Navigation/ChefDeService/DemandesConge';
import CalendrierAbsencesChef from '@/Navigation/ChefDeService/CalendrierAbsences';
import PlanDeServiceChef from '@/Navigation/ChefDeService/PlanDeService';
import EquipeSoldesChef from '@/Navigation/ChefDeService/EquipeSoldes';
import ImportPersonnelChef from '@/Navigation/ChefDeService/ImportPersonnel';
import JoursFeriesChef from '@/Navigation/ChefDeService/JoursFeries';
import ClotureAnnuelleChef from '@/Navigation/ChefDeService/ClotureAnnuelle';
import JournalAuditChef from '@/Navigation/ChefDeService/JournalAudit';
import SuiviReprisesChef from '@/Navigation/ChefDeService/SuiviReprises';
import CongesCollectifsChef from '@/Navigation/ChefDeService/CongesCollectifs';

// Paie
import VueGlobalePaie from '@/Navigation/Paie/VueGlobale';
import DossiersAgentsPaie from '@/Navigation/Paie/DossiersAgents';
import LotsDuMoisPaie from '@/Navigation/Paie/LotsDuMois';
import ChargePrevisionnellePaie from '@/Navigation/Paie/ChargePrevisionnelle';
import RapprochementsPaie from '@/Navigation/Paie/Rapprochements';

// Auditeur
import VueGlobaleAuditeur from '@/Navigation/Auditeur/VueGlobale';
import RapportsAuditAuditeur from '@/Navigation/Auditeur/RapportsAudit';
import JournalAuditAuditeur from '@/Navigation/Auditeur/JournalAudit';
import DossiersConsultablesAuditeur from '@/Navigation/Auditeur/DossiersConsultables';

// Direction Générale (DG)
import VueGlobaleDG from '@/Navigation/DirectionGenerale/VueGlobale';
import ChargePrevisionnelleDG from '@/Navigation/DirectionGenerale/ChargePrevisionnelle';
import RapportsSynthetiquesDG from '@/Navigation/DirectionGenerale/RapportsSynthetiques';

export default function App() {
  return (
    <ToastProvider>
      <BrowserRouter>
        <LeaveProvider>
          <Routes>
            {/* Page d'accueil & Connexion */}
            <Route path="/" element={<Connexion />} />
            <Route path="/connexion" element={<Connexion />} />
            <Route path="/NouveauMotDePasse" element={<NouveauMotDePasse />} />
            <Route path="/nouveau-mot-de-passe" element={<NouveauMotDePasse />} />

            {/* Layout principal avec Sidebar, Header, Modales et Navigation */}
            <Route path="/Navigation" element={<NavigationLayout />}>
              {/* Pages transversales */}
              <Route path="Guide" element={<Guide />} />
              <Route path="Profil" element={<Profil />} />

              {/* Rôle : Administrateur */}
              <Route path="Admin" element={<Navigate to="/Navigation/Admin/Vueglobal" replace />} />
              <Route path="Admin/Vueglobal" element={<VueGlobaleAdmin />} />
              <Route path="Admin/VueGlobale" element={<VueGlobaleAdmin />} />
              <Route path="Admin/Utilisateurs" element={<UtilisateursAdmin />} />
              <Route path="Admin/Organisation" element={<OrganisationAdmin />} />
              <Route path="Admin/Sessions" element={<SessionsAdmin />} />
              <Route path="Admin/JoursFeries" element={<JoursFeriesAdmin />} />
              <Route path="Admin/Parametres" element={<ParametresAdmin />} />
              <Route path="Admin/JournalAudit" element={<JournalAuditAdmin />} />

              {/* Rôle : Gestionnaire des congés */}
              <Route path="GestionnaireConge" element={<Navigate to="/Navigation/GestionnaireConge/VueGlobale" replace />} />
              <Route path="GestionnaireConge/VueGlobale" element={<VueGlobaleGestionnaire />} />
              <Route path="GestionnaireConge/DemandesConge" element={<DemandesCongeGestionnaire />} />
              <Route path="GestionnaireConge/Agents" element={<AgentsGestionnaire />} />
              <Route path="GestionnaireConge/ImportPersonnel" element={<ImportPersonnelGestionnaire />} />
              <Route path="GestionnaireConge/CalendrierAbsences" element={<CalendrierAbsencesGestionnaire />} />
              <Route path="GestionnaireConge/JoursFeries" element={<JoursFeriesGestionnaire />} />
              <Route path="GestionnaireConge/Documents" element={<DocumentsGestionnaire />} />
              <Route path="GestionnaireConge/PreparationPaie" element={<PreparationPaieGestionnaire />} />
              <Route path="GestionnaireConge/PlanPluriannuel" element={<PlanPluriannuelGestionnaire />} />
              <Route path="GestionnaireConge/SuiviReprises" element={<SuiviReprisesGestionnaire />} />
              <Route path="GestionnaireConge/SortieAgent" element={<SortieAgentGestionnaire />} />
              <Route path="GestionnaireConge/CongesCollectifs" element={<CongesCollectifsGestionnaire />} />

              {/* Rôle : DRH */}
              <Route path="DRH" element={<Navigate to="/Navigation/DRH/VueGlobale" replace />} />
              <Route path="DRH/VueGlobale" element={<VueGlobaleDRH />} />
              <Route path="DRH/DemandesConge" element={<DemandesCongeDRH />} />
              <Route path="DRH/Validations" element={<ValidationsDRH />} />
              <Route path="DRH/Agents" element={<AgentsDRH />} />
              <Route path="DRH/ImportPersonnel" element={<ImportPersonnelDRH />} />
              <Route path="DRH/CalendrierAbsences" element={<CalendrierAbsencesDRH />} />
              <Route path="DRH/JoursFeries" element={<JoursFeriesDRH />} />
              <Route path="DRH/ClotureAnnuelle" element={<ClotureAnnuelleDRH />} />
              <Route path="DRH/PlanPluriannuel" element={<PlanPluriannuelDRH />} />
              <Route path="DRH/DocumentsPaie" element={<DocumentsPaieDRH />} />
              <Route path="DRH/AnalysesRapports" element={<AnalysesRapportsDRH />} />
              <Route path="DRH/JournalAudit" element={<JournalAuditDRH />} />
              <Route path="DRH/SuiviReprises" element={<SuiviReprisesDRH />} />
              <Route path="DRH/SortieAgent" element={<SortieAgentDRH />} />
              <Route path="DRH/CongesCollectifs" element={<CongesCollectifsDRH />} />

              {/* Rôle : Chef de service */}
              <Route path="ChefDeService" element={<Navigate to="/Navigation/ChefDeService/VueGlobale" replace />} />
              <Route path="ChefDeService/VueGlobale" element={<VueGlobaleChef />} />
              <Route path="ChefDeService/Validations" element={<ValidationsChef />} />
              <Route path="ChefDeService/DemandesConge" element={<DemandesCongeChef />} />
              <Route path="ChefDeService/CalendrierAbsences" element={<CalendrierAbsencesChef />} />
              <Route path="ChefDeService/PlanDeService" element={<PlanDeServiceChef />} />
              <Route path="ChefDeService/EquipeSoldes" element={<EquipeSoldesChef />} />
              <Route path="ChefDeService/ImportPersonnel" element={<ImportPersonnelChef />} />
              <Route path="ChefDeService/JoursFeries" element={<JoursFeriesChef />} />
              <Route path="ChefDeService/ClotureAnnuelle" element={<ClotureAnnuelleChef />} />
              <Route path="ChefDeService/JournalAudit" element={<JournalAuditChef />} />
              <Route path="ChefDeService/SuiviReprises" element={<SuiviReprisesChef />} />
              <Route path="ChefDeService/CongesCollectifs" element={<CongesCollectifsChef />} />

              {/* Rôle : Paie */}
              <Route path="Paie" element={<Navigate to="/Navigation/Paie/VueGlobale" replace />} />
              <Route path="Paie/VueGlobale" element={<VueGlobalePaie />} />
              <Route path="Paie/DossiersAgents" element={<DossiersAgentsPaie />} />
              <Route path="Paie/LotsDuMois" element={<LotsDuMoisPaie />} />
              <Route path="Paie/ChargePrevisionnelle" element={<ChargePrevisionnellePaie />} />
              <Route path="Paie/Rapprochements" element={<RapprochementsPaie />} />

              {/* Rôle : Auditeur */}
              <Route path="Auditeur" element={<Navigate to="/Navigation/Auditeur/VueGlobale" replace />} />
              <Route path="Auditeur/VueGlobale" element={<VueGlobaleAuditeur />} />
              <Route path="Auditeur/RapportsAudit" element={<RapportsAuditAuditeur />} />
              <Route path="Auditeur/JournalAudit" element={<JournalAuditAuditeur />} />
              <Route path="Auditeur/DossiersConsultables" element={<DossiersConsultablesAuditeur />} />

              {/* Rôle : Direction Générale */}
              <Route path="DirectionGenerale" element={<Navigate to="/Navigation/DirectionGenerale/VueGlobale" replace />} />
              <Route path="DirectionGenerale/VueGlobale" element={<VueGlobaleDG />} />
              <Route path="DirectionGenerale/ChargePrevisionnelle" element={<ChargePrevisionnelleDG />} />
              <Route path="DirectionGenerale/RapportsSynthetiques" element={<RapportsSynthetiquesDG />} />
            </Route>

            {/* Redirection fallback */}
            <Route path="*" element={<Navigate to="/" replace />} />
          </Routes>
        </LeaveProvider>
      </BrowserRouter>
    </ToastProvider>
  );
}
