import { Activity, AlarmClock, Archive, ArrowDownToLine, ArrowLeft, ArrowRight, Bell, Building2, CalendarDays, Check, CheckCheck, ChevronDown, CircleHelp, Clock3, FileCheck2, FileClock, FileSpreadsheet, FileText, Filter, Fingerprint, LayoutDashboard, LogOut, Menu, Moon, MoreHorizontal, Pencil, Plus, Search, Settings2, ShieldCheck, Sun, Users, WalletCards, X, XCircle } from 'lucide-react';

export const roles = ['DRH', 'Gestionnaire des congés', 'Chef de service', 'Paie', 'Auditeur', 'Administrateur', 'DG'];
export const persona = { DRH: 'Marie Moussavou', 'Gestionnaire des congés': 'Paul Ndong', 'Chef de service': 'Éric Bivigou', Paie: 'Nadia Obame', Auditeur: 'Lucie Nguema', Administrateur: 'Système LEAVE', DG: 'Direction générale' };

export const roleToUrl = {
    Administrateur: 'Admin',
    'Gestionnaire des congés': 'GestionnaireConge',
    DRH: 'DRH',
    'Chef de service': 'ChefDeService',
    Paie: 'Paie',
    Auditeur: 'Auditeur',
    DG: 'DirectionGenerale',
};

export const urlToRole = {
    Admin: 'Administrateur',
    GestionnaireConge: 'Gestionnaire des congés',
    DRH: 'DRH',
    ChefDeService: 'Chef de service',
    Paie: 'Paie',
    Auditeur: 'Auditeur',
    DirectionGenerale: 'DG',
};

export const rolePageRoutes = {
    Administrateur: {
        overview: '/Navigation/Admin/Vueglobal',
        users: '/Navigation/Admin/Utilisateurs',
        organisation: '/Navigation/Admin/Organisation',
        sessions: '/Navigation/Admin/Sessions',
        holidays: '/Navigation/Admin/JoursFeries',
        settings: '/Navigation/Admin/Parametres',
        audit: '/Navigation/Admin/JournalAudit',
    },
    'Gestionnaire des congés': {
        overview: '/Navigation/GestionnaireConge/VueGlobale',
        requests: '/Navigation/GestionnaireConge/DemandesConge',
        agents: '/Navigation/GestionnaireConge/Agents',
        import: '/Navigation/GestionnaireConge/ImportPersonnel',
        calendar: '/Navigation/GestionnaireConge/CalendrierAbsences',
        holidays: '/Navigation/GestionnaireConge/JoursFeries',
        documents: '/Navigation/GestionnaireConge/Documents',
        payroll: '/Navigation/GestionnaireConge/PreparationPaie',
        planning: '/Navigation/GestionnaireConge/PlanPluriannuel',
        returns: '/Navigation/GestionnaireConge/SuiviReprises',
        exits: '/Navigation/GestionnaireConge/SortieAgent',
        collective: '/Navigation/GestionnaireConge/CongesCollectifs',
    },
    DRH: {
        overview: '/Navigation/DRH/VueGlobale',
        requests: '/Navigation/DRH/DemandesConge',
        validation: '/Navigation/DRH/Validations',
        agents: '/Navigation/DRH/Agents',
        import: '/Navigation/DRH/ImportPersonnel',
        calendar: '/Navigation/DRH/CalendrierAbsences',
        holidays: '/Navigation/DRH/JoursFeries',
        close: '/Navigation/DRH/ClotureAnnuelle',
        planning: '/Navigation/DRH/PlanPluriannuel',
        payroll: '/Navigation/DRH/DocumentsPaie',
        reports: '/Navigation/DRH/AnalysesRapports',
        audit: '/Navigation/DRH/JournalAudit',
        returns: '/Navigation/DRH/SuiviReprises',
        exits: '/Navigation/DRH/SortieAgent',
        collective: '/Navigation/DRH/CongesCollectifs',
    },
    'Chef de service': {
        overview: '/Navigation/ChefDeService/VueGlobale',
        validation: '/Navigation/ChefDeService/Validations',
        requests: '/Navigation/ChefDeService/DemandesConge',
        calendar: '/Navigation/ChefDeService/CalendrierAbsences',
        planning: '/Navigation/ChefDeService/PlanDeService',
        agents: '/Navigation/ChefDeService/EquipeSoldes',
        import: '/Navigation/ChefDeService/ImportPersonnel',
        holidays: '/Navigation/ChefDeService/JoursFeries',
        close: '/Navigation/ChefDeService/ClotureAnnuelle',
        audit: '/Navigation/ChefDeService/JournalAudit',
        returns: '/Navigation/ChefDeService/SuiviReprises',
        collective: '/Navigation/ChefDeService/CongesCollectifs',
    },
    Paie: {
        overview: '/Navigation/Paie/VueGlobale',
        agents: '/Navigation/Paie/DossiersAgents',
        payroll: '/Navigation/Paie/LotsDuMois',
        planning: '/Navigation/Paie/ChargePrevisionnelle',
        reports: '/Navigation/Paie/Rapprochements',
    },
    Auditeur: {
        overview: '/Navigation/Auditeur/VueGlobale',
        reports: '/Navigation/Auditeur/RapportsAudit',
        audit: '/Navigation/Auditeur/JournalAudit',
        requests: '/Navigation/Auditeur/DossiersConsultables',
    },
    DG: {
        overview: '/Navigation/DirectionGenerale/VueGlobale',
        planning: '/Navigation/DirectionGenerale/ChargePrevisionnelle',
        reports: '/Navigation/DirectionGenerale/RapportsSynthetiques',
    },
};

export const initialRequests = [
    { id: 'CG-2026-0842', employee: 'Jean Mba', initials: 'JM', department: 'Exploitation', type: 'Congé annuel', start: '2026-12-07', days: 12, status: 'En attente DRH', createdBy: 'Paul Ndong', step: 2 },
    { id: 'CG-2026-0851', employee: 'Sylvie Obame', initials: 'SO', department: 'Commercial', type: 'Congé annuel', start: '2026-12-14', days: 6, status: 'À valider · niveau 1', createdBy: 'Paul Ndong', step: 1 },
    { id: 'CG-2026-0839', employee: 'Patrick Nzé', initials: 'PN', department: 'Technique', type: 'Permission exceptionnelle', start: '2026-12-01', days: 3, status: 'Approuvée', createdBy: 'Paul Ndong', step: 3 },
    { id: 'CG-2026-0821', employee: 'Alice Ondo', initials: 'AO', department: 'Exploitation', type: 'Congé annuel', start: '2026-12-03', days: 4, status: 'Approuvée', createdBy: 'Marie Moussavou', step: 3 },
    { id: 'CG-2026-0827', employee: 'Rodrigue Ella', initials: 'RE', department: 'Finance', type: 'Permission exceptionnelle', start: '2026-11-30', days: 1, status: 'Approuvée', createdBy: 'Marie Moussavou', step: 3 },
    { id: 'CG-2026-0829', employee: 'Armelle Ondo', initials: 'AO', department: 'Support', type: 'Congé annuel', start: '2026-12-11', days: 3, status: 'Approuvée', createdBy: 'Marie Moussavou', step: 3 },
    { id: 'CG-2026-0830', employee: 'Armelle Ondo', initials: 'AO', department: 'Support', type: 'Congé annuel', start: '2026-11-16', days: 6, status: 'Refusée', createdBy: 'Paul Ndong', step: 3, reason: 'Effectif minimal non atteint sur cette période.' },
    { id: 'CG-2026-0824', employee: 'Estelle Moukagni', initials: 'EM', department: 'Exploitation', type: 'Maternité', start: '2026-12-21', days: 30, status: 'En attente DRH', createdBy: 'Paul Ndong', step: 2 },
];

export const agentsSeed = [
    { name: 'Alice Ondo', initials: 'AO', department: 'Exploitation', job: 'Responsable d’équipe', balance: 18, seniority: '9 ans' },
    { name: 'Jean Mba', initials: 'JM', department: 'Exploitation', job: 'Agent d’exploitation', balance: 18, seniority: '10 ans' },
    { name: 'Sylvie Obame', initials: 'SO', department: 'Commercial', job: 'Chargée de clientèle', balance: 24, seniority: '7 ans' },
    { name: 'Patrick Nzé', initials: 'PN', department: 'Technique', job: 'Technicien réseau', balance: 9, seniority: '5 ans' },
    { name: 'Armelle Ondo', initials: 'AO', department: 'Support', job: 'Assistante administrative', balance: 12, seniority: '3 ans' },
    { name: 'Rodrigue Ella', initials: 'RE', department: 'Finance', job: 'Comptable', balance: 2, seniority: '8 mois' },
    { name: 'Estelle Moukagni', initials: 'EM', department: 'Exploitation', job: 'Agent d’exploitation', balance: 30, seniority: '14 ans' },
];

export const navByRole = {
    DRH: [
        { section: 'PILOTAGE', items: [{ id: 'overview', label: 'Vue d’ensemble', icon: LayoutDashboard }, { id: 'requests', label: 'Demandes de congé', icon: FileClock }, { id: 'validation', label: 'Validations', icon: CheckCheck }] },
        { section: 'GESTION RH', items: [{ id: 'agents', label: 'Agents', icon: Users }, { id: 'import', label: 'Import du personnel, des soldes d’ouverture et des congés', icon: ArrowDownToLine }, { id: 'calendar', label: 'Calendrier des absences', icon: CalendarDays }, { id: 'holidays', label: 'Jours fériés · P39', icon: CalendarDays }, { id: 'close', label: 'Clôture annuelle · P09', icon: CheckCheck }, { id: 'planning', label: 'Plan pluriannuel', icon: Activity }] },
        { section: 'OPÉRATIONS', items: [{ id: 'payroll', label: 'Documents & paie', icon: WalletCards }, { id: 'reports', label: 'Analyses & rapports', icon: FileSpreadsheet }, { id: 'audit', label: 'Journal d’audit', icon: Fingerprint }] },
    ],
    'Gestionnaire des congés': [
        { section: 'MON ESPACE', items: [{ id: 'overview', label: 'Vue d’ensemble', icon: LayoutDashboard }, { id: 'requests', label: 'Demandes de congé', icon: FileClock }, { id: 'agents', label: 'Agents', icon: Users }, { id: 'import', label: 'Import du personnel, des soldes d’ouverture et des congés', icon: ArrowDownToLine }] },
        { section: 'TRAITEMENT', items: [{ id: 'calendar', label: 'Calendrier des absences', icon: CalendarDays }, { id: 'holidays', label: 'Jours fériés · P39', icon: CalendarDays }, { id: 'documents', label: 'Numérisation & dossiers', icon: Archive }, { id: 'payroll', label: 'Préparation paie', icon: WalletCards }, { id: 'planning', label: 'Plan pluriannuel', icon: Activity }] },
    ],
    'Chef de service': [
        { section: 'MON PÉRIMÈTRE', items: [{ id: 'overview', label: 'Vue d’ensemble', icon: LayoutDashboard }, { id: 'validation', label: 'Validations · niveau 1', icon: CheckCheck }, { id: 'requests', label: 'Demandes de congé', icon: FileClock }, { id: 'calendar', label: 'Calendrier des absences', icon: CalendarDays }, { id: 'planning', label: 'Plan de service', icon: Activity }] },
        { section: 'SUIVI', items: [{ id: 'agents', label: 'Équipe & soldes', icon: Users }, { id: 'import', label: 'Import du personnel, des soldes d’ouverture et des congés', icon: ArrowDownToLine }, { id: 'holidays', label: 'Jours fériés · P39', icon: CalendarDays }, { id: 'close', label: 'Clôture annuelle · simulation', icon: CheckCheck }, { id: 'audit', label: 'Journal d’audit', icon: Fingerprint }] },
    ],
    Paie: [
        { section: 'ESPACE PAIE', items: [{ id: 'overview', label: 'Vue d’ensemble', icon: LayoutDashboard }, { id: 'agents', label: 'Dossiers des agents', icon: Users }, { id: 'payroll', label: 'Lots du mois', icon: WalletCards }, { id: 'planning', label: 'Charge prévisionnelle', icon: Activity }, { id: 'reports', label: 'Rapprochements', icon: FileSpreadsheet }] },
    ],
    Auditeur: [
        { section: 'CONSULTATION', items: [{ id: 'overview', label: 'Vue d’ensemble', icon: LayoutDashboard }, { id: 'reports', label: 'Rapports d’audit', icon: FileSpreadsheet }, { id: 'audit', label: 'Journal d’audit', icon: Fingerprint }, { id: 'requests', label: 'Dossiers consultables', icon: FileText }] },
    ],
    Administrateur: [
        { section: 'SYSTÈME', items: [{ id: 'overview', label: 'Santé du système', icon: Activity }, { id: 'users', label: 'Utilisateurs & droits', icon: Users }, { id: 'organisation', label: 'Directions, zones & services', icon: Building2 }, { id: 'sessions', label: 'Historique des connexions', icon: Clock3 }, { id: 'holidays', label: 'Jours fériés · P39', icon: CalendarDays }, { id: 'settings', label: 'Politique de sécurité', icon: Settings2 }, { id: 'audit', label: 'Journal d’audit', icon: Fingerprint }] },
    ],
    DG: [
        { section: 'INDICATEURS', items: [{ id: 'overview', label: 'Vue d’ensemble', icon: LayoutDashboard }, { id: 'planning', label: 'Charge prévisionnelle', icon: Activity }, { id: 'reports', label: 'Rapports synthétiques', icon: FileSpreadsheet }] },
    ],
};

export const operationsNavByRole = {
    DRH: [{ section: 'CYCLE DE VIE', items: [{ id: 'returns', label: 'Suivi des reprises', icon: Clock3 }, { id: 'exits', label: 'Sortie de l’agent', icon: LogOut }, { id: 'collective', label: 'Congés collectifs', icon: Users }] }],
    'Gestionnaire des congés': [{ section: 'CYCLE DE VIE', items: [{ id: 'returns', label: 'Suivi des reprises', icon: Clock3 }, { id: 'exits', label: 'Sortie de l’agent', icon: LogOut }, { id: 'collective', label: 'Congés collectifs', icon: Users }] }],
    'Chef de service': [{ section: 'SUIVI', items: [{ id: 'returns', label: 'Suivi des reprises', icon: Clock3 }, { id: 'collective', label: 'Congés collectifs', icon: Users }] }],
};

export const fmtDate = (value) => new Date(`${value}T12:00:00`).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });

export const holidayRegister = [
    ['2026-01-01', 'Jour de l’an', 'Confirmé'], ['2026-04-06', 'Lundi de Pâques', 'Confirmé'], ['2026-04-17', 'Journée des droits de la femme', 'Confirmé'], ['2026-05-01', 'Fête du travail', 'Confirmé'], ['2026-05-14', 'Ascension', 'Confirmé'], ['2026-05-25', 'Lundi de Pentecôte', 'Confirmé'], ['2026-08-15', 'Assomption', 'Confirmé'], ['2026-08-16', 'Fête de l’indépendance', 'Confirmé'], ['2026-08-17', 'Fête de l’indépendance', 'Confirmé'], ['2026-11-01', 'Toussaint', 'Confirmé'], ['2026-12-25', 'Noël', 'Confirmé'],
    ['2027-01-01', 'Jour de l’an', 'Provisoire'], ['2027-03-29', 'Lundi de Pâques', 'Provisoire'], ['2027-04-17', 'Journée des droits de la femme', 'Provisoire'], ['2027-05-01', 'Fête du travail', 'Provisoire'], ['2027-05-06', 'Ascension', 'Provisoire'], ['2027-05-17', 'Lundi de Pentecôte', 'Provisoire'], ['2027-08-15', 'Assomption', 'Provisoire'], ['2027-08-16', 'Fête de l’indépendance', 'Provisoire'], ['2027-08-17', 'Fête de l’indépendance', 'Provisoire'], ['2027-11-01', 'Toussaint', 'Provisoire'], ['2027-12-25', 'Noël', 'Provisoire'],
];

export const statusClass = (status) => status.includes('Approuvée') || status === 'Lot validé et verrouillé' || status === 'Traité' ? 'success' : status.includes('Refusée') || status.includes('Erreur') ? 'danger' : status.includes('attente') || status.includes('valider') || status.includes('Préparation') || status.includes('Provisoire') || status.includes('confirmer') || status.includes('arbitrer') || status.includes('recalculer') || status.includes('Hypothèse') ? 'warning' : 'neutral';
