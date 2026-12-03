'use client';
import { createContext, useContext, useMemo, useState, useEffect } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { useConfirmToast, useToast } from '@/Component/ToastProvider';
import {
    fetchCurrentUser,
    getRoleLandingPath,
    getStoredToken,
    getStoredUser,
    logout as apiLogout,
    mapBackendRole,
} from '@/api/auth';
import { initialRequests, agentsSeed, persona, roles, holidayRegister, roleToUrl, urlToRole } from './navigationData';

const LeaveContext = createContext(null);

const formatAuditValue = (value) => (value === undefined || value === null || value === '' ? '—' : String(value));
const auditChanges = (pairs) => pairs
    .filter(([, before, after]) => formatAuditValue(before) !== formatAuditValue(after))
    .map(([field, before, after]) => ({ field, before: formatAuditValue(before), after: formatAuditValue(after) }));
const auditSnapshot = (pairs) => pairs.map(([field, value]) => ({ field, value: formatAuditValue(value) }));

export function LeaveProvider({ children }) {
    const showToast = useToast();
    const confirmAction = useConfirmToast();
    const location = useLocation();
    const navigate = useNavigate();

    // Detect role from URL if present (/Navigation/Admin/..., /Navigation/DRH/...)
    const detectedRole = useMemo(() => {
        const parts = location.pathname.split('/');
        if (parts[1]?.toLowerCase() === 'navigation' && parts[2]) {
            return urlToRole[parts[2]] ?? null;
        }
        return null;
    }, [location.pathname]);

    const [authUser, setAuthUser] = useState(() => getStoredUser());
    const [role, setRole] = useState(() => detectedRole ?? (getStoredUser()?.primary_role ? mapBackendRole(getStoredUser().primary_role) : 'Administrateur'));
    const [loginRole, setLoginRole] = useState(() => (getStoredUser()?.primary_role ? mapBackendRole(getStoredUser().primary_role) : 'Administrateur'));
    const [dark, setDark] = useState(false);

    useEffect(() => {
        document.documentElement.classList.toggle('theme-dark', dark);
        document.body.classList.toggle('theme-dark', dark);
    }, [dark]);
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const [requests, setRequests] = useState(initialRequests);
    const [agents, setAgents] = useState(agentsSeed);
    const [query, setQuery] = useState('');
    const [filter, setFilter] = useState('Toutes');
    const [modal, setModal] = useState(null);
    const [selected, setSelected] = useState(null);
    const [notifications, setNotifications] = useState(false);
    const [profileOpen, setProfileOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const [rejectReason, setRejectReason] = useState('');
    const [form, setForm] = useState({
        employee: '',
        type: 'Congé annuel',
        start: '',
        days: 5,
        receivedAt: '2026-11-27',
        initialVisa: 'À viser par le chef de service',
        specialProcessing: 'Aucun',
        justification: '',
        supportingDocument: '',
    });
    const [month, setMonth] = useState(11);
    const [year, setYear] = useState(2026);
    const [sessions, setSessions] = useState([
        { id: 'session-demo-1', name: 'Marie Moussavou', email: 'marie.moussavou@leave.ga', role: 'DRH', browser: 'Chrome · Windows', device: 'Ordinateur · Libreville', connectedAt: '27 nov. 2026 · 08:12', durationSeconds: 12540, status: 'En ligne' },
        { id: 'session-demo-2', name: 'Paul Ndong', email: 'paul.ndong@leave.ga', role: 'Gestionnaire des congés', browser: 'Firefox · Windows', device: 'Ordinateur · Libreville', connectedAt: '27 nov. 2026 · 08:46', durationSeconds: 8420, status: 'En ligne' },
        { id: 'session-demo-3', name: 'Éric Bivigou', email: 'eric.bivigou@leave.ga', role: 'Chef de service', browser: 'Safari · macOS', device: 'Ordinateur · Libreville', connectedAt: '27 nov. 2026 · 07:58', durationSeconds: 16100, status: 'Déconnecté' },
    ]);
    const [customHolidays, setCustomHolidays] = useState([]);
    const [holidayForm, setHolidayForm] = useState({ date: '', label: '' });
    const [editingHolidayDate, setEditingHolidayDate] = useState(null);
    const [importProcessed, setImportProcessed] = useState(false);
    const [auditEvents, setAuditEvents] = useState([
        { id: 'audit-request-create', actor: 'Paul Ndong', actorRole: 'Gestionnaire des congés', actorEmail: 'paul.ndong@leave.ga', action: 'a créé la demande CG-2026-0851', target: 'CG-2026-0851', timestamp: '27/11/2026 09:14:32', category: 'Modification', operation: 'create', snapshot: [{ field: 'Agent concerné', value: 'Sylvie Obame' }, { field: 'Direction', value: 'Commercial' }, { field: 'Nature du congé', value: 'Congé annuel' }, { field: 'Date de réception', value: '27/11/2026' }, { field: 'Date de départ', value: '14/12/2026' }, { field: 'Durée (jours ouvrables)', value: '6' }, { field: 'Statut', value: 'À valider · niveau 1' }], changes: [] },
        { id: 'audit-request-update', actor: 'Éric Bivigou', actorRole: 'Chef de service', actorEmail: 'eric.bivigou@leave.ga', action: 'a validé au niveau 1 CG-2026-0842', target: 'CG-2026-0842', timestamp: '27/11/2026 10:02:11', category: 'Modification', operation: 'update', snapshot: [], changes: [{ field: 'Statut', before: 'À valider · niveau 1', after: 'En attente DRH' }] },
        { id: 'audit-dashboard-view', actor: 'Marie Moussavou', actorRole: 'DRH', actorEmail: 'marie.moussavou@leave.ga', action: 'a consulté le tableau de bord', timestamp: '27/11/2026 08:58:04', category: 'Activité', operation: 'access', snapshot: [], changes: [] },
    ]);
    const [planningNotes, setPlanningNotes] = useState('');
    const [searchTerm, setSearchTerm] = useState('');
    const [uploaded, setUploaded] = useState(false);

    // Sync role when URL changes & enforce route guard for /Navigation/*
    useEffect(() => {
        const isProtectedRoute = location.pathname.toLowerCase().startsWith('/navigation');
        const token = getStoredToken();

        if (isProtectedRoute && !token) {
            navigate('/', { replace: true });
            return;
        }

        if (isProtectedRoute && authUser) {
            const allowedFrontendRoles = (authUser.roles || []).map((r) => mapBackendRole(r.code));
            if (detectedRole && allowedFrontendRoles.length > 0 && !allowedFrontendRoles.includes(detectedRole)) {
                const fallbackRole = allowedFrontendRoles[0];
                setRole(fallbackRole);
                navigate(getRoleLandingPath(fallbackRole), { replace: true });
                return;
            }
        }

        if (detectedRole && detectedRole !== role) {
            setRole(detectedRole);
        }
    }, [detectedRole, location.pathname, authUser]);

    // Refresh authenticated user profile from Laravel when token exists
    useEffect(() => {
        if (!getStoredToken()) return;
        let cancelled = false;

        fetchCurrentUser()
            .then((data) => {
                if (cancelled || !data?.user) return;
                setAuthUser(data.user);
                if (data.user.primary_role && !detectedRole) {
                    const mapped = mapBackendRole(data.user.primary_role);
                    setRole(mapped);
                    setLoginRole(mapped);
                }
            })
            .catch(() => {
                if (cancelled) return;
                setAuthUser(null);
                if (location.pathname.toLowerCase().startsWith('/navigation')) {
                    navigate('/', { replace: true });
                }
            });

        return () => {
            cancelled = true;
        };
    }, []);

    const notify = (text, type = 'success') => showToast(text, type);
    const currentRole = role ?? loginRole;

    const record = (text, details = {}) => setAuditEvents((events) => [{
        id: crypto.randomUUID(),
        actor: authUser?.nom ?? persona[currentRole] ?? 'Utilisateur',
        actorRole: currentRole,
        actorEmail: authUser?.email ?? '',
        action: text,
        operation: details.operation ?? 'access',
        target: details.target,
        changes: details.changes ?? [],
        snapshot: details.snapshot ?? [],
        timestamp: new Date().toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'medium' }),
        category: /jour|férié/i.test(text) ? 'Calendrier' : /accès|compte|rôle/i.test(text) ? 'Accès' : /sécurité|authentification|politique/i.test(text) ? 'Sécurité' : /a ajouté|a supprimé|a modifié|a créé|a validé|a approuvé|a refusé/i.test(text) ? 'Modification' : 'Activité',
    }, ...events]);

    const approveRequest = (item) => {
        if (currentRole !== 'DRH' && currentRole !== 'Chef de service') {
            notify('Votre rôle ne permet pas de valider cette demande.', 'error');
            return;
        }
        if (item.createdBy === persona[currentRole]) {
            notify('Vous ne pouvez pas valider une demande que vous avez saisie.', 'error');
            return;
        }
        const nextStatus = currentRole === 'DRH' ? 'Approuvée' : 'En attente DRH';
        setRequests((list) => list.map((request) => request.id === item.id ? { ...request, status: nextStatus, step: nextStatus === 'Approuvée' ? 3 : 2, initialVisa: currentRole === 'Chef de service' ? `Accordé par ${persona[currentRole]}` : request.initialVisa } : request));
        record(`${nextStatus === 'Approuvée' ? 'a approuvé' : 'a validé au niveau 1'} ${item.id}`, { operation: 'update', target: item.id, changes: auditChanges([['Statut', item.status, nextStatus], ['Visa initial', item.initialVisa, currentRole === 'Chef de service' ? `Accordé par ${persona[currentRole]}` : item.initialVisa]]) });
        notify(nextStatus === 'Approuvée' ? `Demande ${item.id} approuvée et transmise à la paie.` : `Demande ${item.id} transmise à la DRH.`);
    };

    const addRequest = () => {
        const employee = agents.find((item) => item.name === form.employee);
        if (!employee || !form.start || form.days < 1 || !form.receivedAt || !form.initialVisa || !form.justification.trim()) {
            notify('Complétez l’agent, les dates, la durée, le visa initial et le motif.', 'error');
            return;
        }
        const created = { id: `CG-${year}-${String(860 + requests.length).padStart(4, '0')}`, employee: employee.name, initials: employee.initials, department: employee.department, type: form.type, start: form.start, days: Number(form.days), status: 'À valider · niveau 1', createdBy: persona[currentRole], step: 0, receivedAt: form.receivedAt, initialVisa: form.initialVisa, specialProcessing: form.specialProcessing, justification: form.justification.trim(), supportingDocument: form.supportingDocument.trim() };
        setRequests((list) => [created, ...list]);
        record(`a créé la demande ${created.id}`, { operation: 'create', target: created.id, snapshot: auditSnapshot([['Agent concerné', created.employee], ['Direction', created.department], ['Nature du congé', created.type], ['Date de réception', created.receivedAt], ['Date de départ', created.start], ['Durée (jours ouvrables)', created.days], ['Visa initial', created.initialVisa], ['Statut', created.status]]) });
        setModal(null);
        setForm({ employee: '', type: 'Congé annuel', start: '', days: 5, receivedAt: '2026-11-27', initialVisa: 'À viser par le chef de service', specialProcessing: 'Aucun', justification: '', supportingDocument: '' });
        notify(`Demande ${created.id} créée : visa initial et contrôle des pièces requis.`);
    };

    const addAgentFromRegister = (draft) => {
        const name = draft.name.trim();
        if (name.length < 3) {
            notify('Saisissez au moins trois caractères pour le nom de l’agent.', 'error');
            return;
        }
        const initials = name.split(/\s+/).map((part) => part[0]).join('').slice(0, 2).toUpperCase();
        const created = { ...draft, name, initials, balance: Number(draft.balance ?? 18) };
        setAgents((items) => [created, ...items]);
        record(`a ajouté la fiche de ${name}`, { operation: 'create', target: draft.matricule || name, snapshot: auditSnapshot([['Nom', name], ['Matricule', draft.matricule], ['Civilité', draft.civilite], ['Direction / agence', draft.direction], ['Service', draft.department], ['Fonction', draft.job], ['Date d’embauche', draft.hireDate], ['Ancienneté calculée', draft.seniority], ['Solde disponible (jours)', created.balance]]) });
        notify('Fiche agent créée et ajoutée au registre.');
    };

    const updateAgentFromRegister = (currentAgent, draft) => {
        const name = draft.name.trim();
        if (name.length < 3) {
            notify('Saisissez au moins trois caractères pour le nom de l’agent.', 'error');
            return;
        }
        const initials = name.split(/\s+/).map((part) => part[0]).join('').slice(0, 2).toUpperCase();
        const updated = { ...currentAgent, ...draft, name, initials, balance: Number(draft.balance ?? currentAgent.balance ?? 0) };
        setAgents((items) => items.map((agent) => agent === currentAgent ? updated : agent));
        record(`a modifié la fiche de ${name}`, { operation: 'update', target: updated.matricule || name, changes: auditChanges([['Civilité', currentAgent.civilite, updated.civilite], ['Nom complet', currentAgent.name, updated.name], ['Matricule', currentAgent.matricule, updated.matricule], ['Direction / agence', currentAgent.direction, updated.direction], ['Service', currentAgent.department, updated.department], ['Fonction', currentAgent.job, updated.job], ['Date d’embauche', currentAgent.hireDate, updated.hireDate], ['Ancienneté calculée', currentAgent.seniority, updated.seniority], ['Zone', currentAgent.zone, updated.zone], ['Solde disponible (jours)', currentAgent.balance, updated.balance]]) });
        notify('Fiche agent mise à jour et modification journalisée.');
    };

    const addHoliday = () => {
        const { date, label } = holidayForm;
        if (!date || !label.trim()) {
            notify('Indiquez une date et un libellé pour le jour férié.', 'error');
            return;
        }
        if (holidayRegister.some(([knownDate]) => knownDate === date) || customHolidays.some((item) => item.date === date && item.date !== editingHolidayDate)) {
            notify('Un jour férié est déjà enregistré à cette date.', 'error');
            return;
        }
        const impacted = requests.filter((request) => {
            if (request.status !== 'Approuvée') return false;
            const cursor = new Date(`${request.start}T12:00:00`);
            let counted = 0;
            for (let index = 0; index < 180 && counted < request.days; index += 1) {
                const day = cursor.toISOString().slice(0, 10);
                const knownHoliday = holidayRegister.some(([knownDate]) => knownDate === day) || customHolidays.some((item) => item.date === day);
                if (day === date && cursor.getDay() !== 0 && !knownHoliday) return true;
                if (cursor.getDay() !== 0 && !knownHoliday) counted += 1;
                cursor.setDate(cursor.getDate() + 1);
            }
            return false;
        }).map((request) => request.id);
        setCustomHolidays((items) => editingHolidayDate ? items.map((item) => item.date === editingHolidayDate ? { date, label: label.trim(), impacted } : item) : [...items, { date, label: label.trim(), impacted }]);
        setHolidayForm({ date: '', label: '' });
        setModal(null);
        record(`${editingHolidayDate ? 'a modifié' : 'a ajouté'} le jour décrété ${label.trim()}`, { operation: editingHolidayDate ? 'update' : 'create', target: label.trim(), changes: editingHolidayDate ? auditChanges([['Date', editingHolidayDate, date], ['Libellé', customHolidays.find((item) => item.date === editingHolidayDate)?.label, label.trim()]]) : [], snapshot: editingHolidayDate ? [] : auditSnapshot([['Date', date], ['Libellé', label.trim()], ['Congés impactés', impacted.length]]) });
        setEditingHolidayDate(null);
        notify(`Jour décrété ${editingHolidayDate ? 'modifié' : 'ajouté'} à P39 · ${impacted.length} congé${impacted.length === 1 ? '' : 's'} approuvé${impacted.length === 1 ? '' : 's'} à recalculer.`);
    };

    const markPayroll = () => {
        notify('Lot de paie marqué « traité ». Le suivi a été consigné.');
        record('a marqué le lot mensuel comme traité');
    };

    const applyAuthSession = (data) => {
        if (!data?.user) return;
        setAuthUser(data.user);
        const mappedRole = mapBackendRole(data.user.primary_role);
        setRole(mappedRole);
        setLoginRole(mappedRole);
        navigate(getRoleLandingPath(mappedRole));
    };

    const performLogout = async () => {
        await apiLogout();
        setAuthUser(null);
        setProfileOpen(false);
        navigate('/');
        notify('Déconnexion effectuée.');
    };

    const switchRole = (newRole) => {
        setRole(newRole);
        navigate(getRoleLandingPath(newRole));
    };

    const pending = useMemo(() => requests.filter((item) => !['Approuvée', 'Refusée'].includes(item.status)).length, [requests]);

    const filteredRequests = useMemo(() => requests.filter((request) => {
        const matches = `${request.id} ${request.employee} ${request.department} ${request.type}`.toLowerCase().includes(query.toLowerCase());
        const selectedFilter = filter === 'Toutes' || request.status === filter || (filter === 'En cours' && !['Approuvée', 'Refusée'].includes(request.status));
        return matches && selectedFilter;
    }), [requests, query, filter]);

    const value = {
        authUser,
        setAuthUser,
        applyAuthSession,
        performLogout,
        role,
        setRole,
        loginRole,
        setLoginRole,
        currentRole,
        switchRole,
        dark,
        setDark,
        sidebarCollapsed,
        setSidebarCollapsed,
        requests,
        setRequests,
        filteredRequests,
        pending,
        agents,
        setAgents,
        query,
        setQuery,
        filter,
        setFilter,
        modal,
        setModal,
        selected,
        setSelected,
        notifications,
        setNotifications,
        profileOpen,
        setProfileOpen,
        searchOpen,
        setSearchOpen,
        rejectReason,
        setRejectReason,
        form,
        setForm,
        month,
        setMonth,
        year,
        setYear,
        sessions,
        setSessions,
        customHolidays,
        setCustomHolidays,
        holidayForm,
        setHolidayForm,
        editingHolidayDate,
        setEditingHolidayDate,
        importProcessed,
        setImportProcessed,
        auditEvents,
        setAuditEvents,
        planningNotes,
        setPlanningNotes,
        searchTerm,
        setSearchTerm,
        uploaded,
        setUploaded,
        notify,
        confirmAction,
        record,
        approveRequest,
        addRequest,
        addAgentFromRegister,
        updateAgentFromRegister,
        addHoliday,
        markPayroll,
    };

    return <LeaveContext.Provider value={value}>{children}</LeaveContext.Provider>;
}

export function useLeave() {
    const context = useContext(LeaveContext);
    if (!context) {
        throw new Error('useLeave must be used within a LeaveProvider');
    }
    return context;
}
