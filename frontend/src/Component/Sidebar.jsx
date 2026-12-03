'use client';
import { useEffect, useMemo, useState } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import {
    Activity, AlarmClock, Archive, ArrowDownToLine, ArrowLeft, ArrowRight,
    Bell, CalendarDays, Check, CheckCheck, ChevronDown, CircleHelp,
    CircleUserRound, Clock3, FileCheck2, FileClock, FileSpreadsheet, FileText,
    Filter, Fingerprint, LayoutDashboard, LogOut, Menu, Moon, MoreHorizontal,
    Pencil, Plus, Search, Settings2, ShieldCheck, Sun, Users, WalletCards, X, XCircle
} from 'lucide-react';
import { useLeave } from '@/utils/LeaveContext';
import { useLibrevilleClock } from '@/utils/useLibrevilleClock';
import { mapBackendRole } from '@/api/auth';
import { Modal, RequestDetails } from '@/Component/ComposantsCommuns';
import { persona, navByRole, operationsNavByRole, rolePageRoutes, roleToUrl, urlToRole } from '@/utils/navigationData';

export default function NavigationLayout() {
    const location = useLocation();
    const navigate = useNavigate();
    const { dateLabel, timeLabel } = useLibrevilleClock();
    const {
        authUser, performLogout,
        role, setRole, currentRole, switchRole, dark, setDark, sidebarCollapsed, setSidebarCollapsed,
        requests, agents, query, setQuery, filter, setFilter, modal, setModal, selected, setSelected,
        notifications, setNotifications, profileOpen, setProfileOpen, searchOpen, setSearchOpen,
        rejectReason, setRejectReason, form, setForm, sessions,
        holidayForm, setHolidayForm, editingHolidayDate, setEditingHolidayDate,
        customHolidays, setCustomHolidays, auditEvents, pending,
        searchTerm, setSearchTerm, notify, record, approveRequest, addRequest,
        addHoliday
    } = useLeave();

    const displayName = authUser?.nom || authUser?.identifiant || persona[currentRole] || 'Utilisateur';
    const userInitials = displayName.split(/\s+/).map((p) => p[0]).join('').slice(0, 2).toUpperCase();
    const allowedRoles = useMemo(() => {
        if (authUser?.roles?.length) {
            return [...new Set(authUser.roles.map((r) => mapBackendRole(r.code)))];
        }
        return [currentRole];
    }, [authUser, currentRole]);

    const allNav = useMemo(() => {
        const base = navByRole[currentRole] ?? [];
        const ops = operationsNavByRole[currentRole] ?? [];
        const combined = [
            ...base,
            ...ops,
            { section: 'COMPTE', items: [{ id: 'profile', label: 'Mon profil', icon: CircleUserRound }] },
        ];
        return combined
            .map((group) => ({
                ...group,
                items: group.items.filter((item) => currentRole === 'Administrateur' || !['audit', 'sessions'].includes(item.id)),
            }))
            .filter((group) => group.items.length > 0);
    }, [currentRole]);

    const getItemUrl = (itemId) => {
        if (itemId === 'profile') return '/Navigation/Profil';
        return rolePageRoutes[currentRole]?.[itemId] ?? (currentRole === 'Administrateur' ? '/Navigation/Admin/Vueglobal' : `/Navigation/${roleToUrl[currentRole]}/VueGlobale`);
    };

    return (
        <div className={`workspace ${dark ? 'theme-dark' : ''} ${sidebarCollapsed ? 'sidebar-collapsed' : ''}`}>
            {/* Sidebar */}
            <aside className="sidebar">
                <div className="brand-lockup">
                    <img src="/leav-logo.png" alt="LEAVE" />
                    <span>ESPACE RH</span>
                </div>

                <nav className="side-nav" aria-label="Navigation principale">
                    {allNav.map((group) => (
                        <div className="nav-group" key={group.section}>
                            <div className="nav-title">{group.section}</div>
                            {group.items.map((item) => {
                                const Icon = item.icon;
                                const targetUrl = getItemUrl(item.id);
                                const isCurrent = location.pathname.toLowerCase() === targetUrl.toLowerCase();
                                const count = item.id === 'validation'
                                    ? (currentRole === 'DRH'
                                        ? requests.filter((r) => r.status === 'En attente DRH').length
                                        : requests.filter((r) => r.status.includes('niveau 1')).length)
                                    : item.id === 'requests'
                                        ? pending
                                        : 0;

                                return (
                                    <NavLink
                                        key={item.id}
                                        to={targetUrl}
                                        className={`nav-item ${isCurrent ? 'selected' : ''}`}
                                        aria-label={`${item.label}${count > 0 ? ` · ${count} à traiter` : ''}`}
                                        title={item.label}
                                    >
                                        <Icon size={18} strokeWidth={1.8} />
                                        <span>{item.label}</span>
                                        {count > 0 && <span className="nav-count">{count}</span>}
                                    </NavLink>
                                );
                            })}
                        </div>
                    ))}
                </nav>

                <div className="sidebar-bottom">
                    <NavLink
                        to="/Navigation/Guide"
                        className="support-card"
                        aria-label="Ouvrir le guide LEAV et la liste des écrans"
                    >
                        <div className="support-icon"><CircleHelp size={17} /></div>
                        <div>
                            <b>Besoin d’aide ?</b>
                            <span>Consulter le guide LEAV</span>
                        </div>
                        <ArrowRight size={15} />
                    </NavLink>

                    <button
                        className="profile-switch"
                        type="button"
                        aria-label={`Profil (${currentRole})`}
                        title={displayName}
                        onClick={() => setProfileOpen(!profileOpen)}
                    >
                        <span className="avatar avatar-dark">
                            {userInitials}
                        </span>
                        <span className="profile-name">
                            <b>{displayName}</b>
                            <small>{currentRole}</small>
                        </span>
                        <MoreHorizontal size={19} />
                    </button>
                </div>
            </aside>

            {/* Main Panel */}
            <main className="main-panel">
                <header className="topbar">
                    <div className="crumb">
                        <button
                            className="icon-button sidebar-toggle"
                            type="button"
                            aria-label={sidebarCollapsed ? 'Afficher le menu de navigation' : 'Réduire le menu de navigation'}
                            aria-expanded={!sidebarCollapsed}
                            title={sidebarCollapsed ? 'Afficher le menu' : 'Réduire le menu'}
                            onClick={() => setSidebarCollapsed(!sidebarCollapsed)}
                        >
                            <Menu size={18} />
                        </button>
                        <span>LEAV</span>
                        <span className="crumb-slash">/</span>
                        <b>{currentRole}</b>
                    </div>

                    <div className="top-actions">
                        <span className="secure-pill" title="Fuseau horaire : Africa/Libreville">
                            <Clock3 size={13} />
                            <span>{dateLabel} · <b>{timeLabel}</b></span>
                        </span>

                        <span className="secure-pill">
                            <span className="live-dot" /> Navigation active
                        </span>

                        <button
                            className="icon-button"
                            aria-label="Recherche"
                            onClick={() => setSearchOpen(!searchOpen)}
                        >
                            <Search size={18} />
                        </button>

                        <button
                            className={`icon-button ${notifications ? 'icon-active' : ''}`}
                            aria-label="Notifications"
                            onClick={() => setNotifications(!notifications)}
                        >
                            <Bell size={18} />
                            {pending > 0 && <i />}
                        </button>

                        <button
                            className="theme-toggle"
                            aria-label={dark ? 'Activer le thème clair' : 'Activer le thème sombre'}
                            onClick={() => setDark(!dark)}
                        >
                            {dark ? <Sun size={17} /> : <Moon size={17} />}
                        </button>

                        {/* Profile Popover / Role Switcher */}
                        <div className="profile-menu-wrap">
                            <button
                                className="top-profile"
                                type="button"
                                aria-label="Afficher les informations du profil"
                                aria-expanded={profileOpen}
                                onClick={() => setProfileOpen(!profileOpen)}
                                title={displayName}
                            >
                                <span className="avatar avatar-green">
                                    {userInitials}
                                </span>
                                <ChevronDown size={14} />
                            </button>

                            {profileOpen && (
                                <section className="profile-popover" aria-label="Profil utilisateur">
                                    <div className="profile-popover-heading">
                                        <span className="avatar avatar-green">
                                            {userInitials}
                                        </span>
                                        <div>
                                            <b>{displayName}</b>
                                            <span>{authUser?.email || currentRole}</span>
                                            <small style={{ display: 'block', color: 'var(--muted)', fontSize: '0.75rem', marginTop: 2 }}>
                                                {currentRole}{authUser?.matricule ? ` · ${authUser.matricule}` : ''}
                                            </small>
                                        </div>
                                    </div>
                                    <div style={{ padding: '8px 12px', borderTop: '1px solid var(--border)' }}>
                                        <Link
                                            to="/Navigation/Profil"
                                            onClick={() => setProfileOpen(false)}
                                            style={{
                                                display: 'flex',
                                                alignItems: 'center',
                                                gap: 8,
                                                padding: '6px 8px',
                                                borderRadius: '6px',
                                                color: 'inherit',
                                                textDecoration: 'none',
                                                fontSize: '0.85rem',
                                                fontWeight: 500,
                                            }}
                                        >
                                            <CircleUserRound size={15} />
                                            <span>Mon profil</span>
                                        </Link>
                                    </div>
                                    {allowedRoles.length > 1 && (
                                        <div style={{ padding: '8px 12px', borderTop: '1px solid var(--border)' }}>
                                            <div style={{ fontSize: '0.75rem', fontWeight: 600, color: 'var(--muted)', marginBottom: 6 }}>
                                                MES RÔLES AUTORISÉS :
                                            </div>
                                            <div style={{ display: 'flex', flexDirection: 'column', gap: 4 }}>
                                                {allowedRoles.map((r) => (
                                                    <button
                                                        key={r}
                                                        type="button"
                                                        onClick={() => {
                                                            switchRole(r);
                                                            setProfileOpen(false);
                                                        }}
                                                        style={{
                                                            textAlign: 'left',
                                                            padding: '6px 8px',
                                                            borderRadius: '6px',
                                                            background: r === currentRole ? 'var(--primary-subtle, #e0f2fe)' : 'transparent',
                                                            color: r === currentRole ? 'var(--primary, #0284c7)' : 'inherit',
                                                            border: 'none',
                                                            cursor: 'pointer',
                                                            fontSize: '0.85rem'
                                                        }}
                                                    >
                                                        {r}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>
                                    )}

                                    <div style={{ padding: '8px 12px', borderTop: '1px solid var(--border)' }}>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setProfileOpen(false);
                                                performLogout();
                                            }}
                                            style={{
                                                width: '100%',
                                                display: 'flex',
                                                alignItems: 'center',
                                                gap: 8,
                                                padding: '7px 8px',
                                                borderRadius: '6px',
                                                background: 'transparent',
                                                color: '#cb4b47',
                                                border: 'none',
                                                cursor: 'pointer',
                                                fontSize: '0.85rem',
                                                fontWeight: 600,
                                            }}
                                        >
                                            <LogOut size={15} />
                                            <span>Déconnexion</span>
                                        </button>
                                    </div>
                                </section>
                            )}
                        </div>
                    </div>
                </header>

                {/* Search overlay */}
                {searchOpen && (
                    <div className="floating-search">
                        <Search size={17} />
                        <input
                            autoFocus
                            placeholder="Rechercher un agent, un dossier, un module…"
                            value={searchTerm}
                            onChange={(event) => setSearchTerm(event.target.value)}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter') {
                                    setQuery(searchTerm);
                                    const reqRoute = rolePageRoutes[currentRole]?.requests;
                                    if (reqRoute) navigate(reqRoute);
                                    setSearchOpen(false);
                                }
                            }}
                        />
                        <button onClick={() => setSearchOpen(false)} aria-label="Fermer"><X size={16} /></button>
                    </div>
                )}

                {/* Notifications overlay */}
                {notifications && (
                    <div className="notification-popover">
                        <div className="popover-heading">
                            <strong>Notifications</strong>
                            <button onClick={() => setNotifications(false)} aria-label="Fermer"><X size={15} /></button>
                        </div>
                        {requests.filter((item) => !['Approuvée', 'Refusée'].includes(item.status)).slice(0, 4).map((item) => (
                            <button
                                className="notification-row"
                                key={item.id}
                                onClick={() => {
                                    setSelected(item);
                                    setModal('details');
                                    setNotifications(false);
                                }}
                            >
                                <span className="notification-dot" />
                                <span>
                                    <b>{item.employee}</b>
                                    <small>{item.status} · {item.id}</small>
                                </span>
                            </button>
                        ))}
                    </div>
                )}

                {/* Page Content from child Route */}
                <div className="page-content">
                    <Outlet />
                </div>

                <footer
                    style={{
                        padding: '12px 18px 14px 12px',
                        borderTop: '1px solid var(--line)',
                        fontSize: '11px',
                        color: 'var(--muted)',
                        display: 'flex',
                        flexWrap: 'wrap',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                        gap: 8,
                        background: 'var(--surface)',
                    }}
                >
                    <span>LEAVE · Tous droits réservés © 2025</span>
                    <span>Logiciel réalisé par DJYEMBI DJYEMBI Hulas Brily</span>
                </footer>
            </main>

            {/* Modals */}
            {modal && (
                <Modal
                    title={
                        modal === 'request' ? 'Nouvelle demande de congé'
                            : modal === 'reject' ? 'Refuser cette demande'
                                : modal === 'details' ? `Dossier · ${selected?.id ?? ''}`
                                    : 'Ajouter un jour décrété'
                    }
                    onClose={() => setModal(null)}
                >
                    {modal === 'request' && (
                        <div className="form-stack">
                            <p className="muted">Saisie de référence · les champs ci-dessous alimentent les demandes de congé.</p>
                            <label htmlFor="request-employee">Agent concerné</label>
                            <select id="request-employee" required value={form.employee} onChange={(e) => setForm({ ...form, employee: e.target.value })}>
                                <option value="">Sélectionner un agent…</option>
                                {agents.map((agent) => <option key={agent.name}>{agent.name}</option>)}
                            </select>
                            <div className="form-row">
                                <div>
                                    <label htmlFor="request-received">Date de réception</label>
                                    <input id="request-received" type="date" required value={form.receivedAt} onChange={(e) => setForm({ ...form, receivedAt: e.target.value })} />
                                </div>
                                <div>
                                    <label htmlFor="request-type">Nature du congé</label>
                                    <select id="request-type" value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
                                        {['Congé annuel', 'Maternité', 'Permission exceptionnelle', 'Sans solde', 'Maladie', 'Convenance personnelle', 'Formation'].map((type) => (
                                            <option key={type}>{type}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            <div className="form-row">
                                <div>
                                    <label htmlFor="request-start">Date de départ souhaitée</label>
                                    <input id="request-start" type="date" required value={form.start} onChange={(e) => setForm({ ...form, start: e.target.value })} />
                                </div>
                                <div>
                                    <label htmlFor="request-days">Durée demandée (jours ouvrables)</label>
                                    <input id="request-days" type="number" min={1} max={90} required value={form.days} onChange={(e) => setForm({ ...form, days: Number(e.target.value) })} />
                                </div>
                            </div>
                            <label htmlFor="request-visa">Visa initial · chef de service</label>
                            <select id="request-visa" required value={form.initialVisa} onChange={(e) => setForm({ ...form, initialVisa: e.target.value })}>
                                <option>À viser par le chef de service</option>
                                <option>Visa papier reçu · à contrôler</option>
                                <option>Visa déjà accordé · à vérifier</option>
                                <option>Visa refusé · retour au gestionnaire</option>
                            </select>
                            <label htmlFor="request-special">Traitement particulier</label>
                            <select id="request-special" value={form.specialProcessing} onChange={(e) => setForm({ ...form, specialProcessing: e.target.value })}>
                                {['Aucun', 'Maternité · pièces à vérifier', 'Maladie · justificatif confidentiel', 'Permission exceptionnelle · motif à valider', 'Sans solde · accord préalable requis', 'Convenance personnelle · arbitrage DRH', 'Autre · préciser dans le motif'].map((opt) => (
                                    <option key={opt}>{opt}</option>
                                ))}
                            </select>
                            <label htmlFor="request-justification">Motif / précisions <span className="required">· obligatoire</span></label>
                            <textarea id="request-justification" rows={3} required minLength={3} placeholder="Motif communiqué et précisions utiles…" value={form.justification} onChange={(e) => setForm({ ...form, justification: e.target.value })} />
                            <label htmlFor="request-document">Pièce justificative / référence</label>
                            <input id="request-document" placeholder="Ex. certificat reçu · référence" value={form.supportingDocument} onChange={(e) => setForm({ ...form, supportingDocument: e.target.value })} />
                            <div className="modal-actions">
                                <button className="button button-quiet" onClick={() => setModal(null)}>Annuler</button>
                                <button className="button button-primary" onClick={addRequest}>Enregistrer le dossier <ArrowRight size={16} /></button>
                            </div>
                        </div>
                    )}

                    {modal === 'reject' && (
                        <div className="form-stack">
                            <div className="notice notice-warning"><XCircle size={18} /><span>Le motif de refus sera consigné dans l'historique du dossier.</span></div>
                            <label>Motif du refus <span className="required">· obligatoire</span></label>
                            <textarea rows={4} minLength={5} placeholder="Précisez la raison de cette décision…" value={rejectReason} onChange={(e) => setRejectReason(e.target.value)} />
                            <div className="modal-actions">
                                <button className="button button-quiet" onClick={() => setModal(null)}>Annuler</button>
                                <button
                                    className="button button-danger"
                                    disabled={rejectReason.trim().length < 5}
                                    onClick={() => {
                                        if (!selected) return;
                                        setRequests((items) => items.map((item) => item.id === selected.id ? { ...item, status: 'Refusée', reason: rejectReason } : item));
                                        record(`a refusé ${selected.id}`, { operation: 'update', target: selected.id, changes: [['Statut', selected.status, 'Refusée'], ['Motif du refus', '—', rejectReason.trim()]] });
                                        setModal(null);
                                        notify('Refus enregistré avec son motif.');
                                    }}
                                >
                                    Confirmer le refus
                                </button>
                            </div>
                        </div>
                    )}

                    {modal === 'details' && selected && (
                        <RequestDetails
                            request={selected}
                            agents={agents}
                            role={currentRole}
                            onApprove={() => {
                                approveRequest(selected);
                                setModal(null);
                            }}
                            onReject={() => {
                                setModal('reject');
                                setRejectReason('');
                            }}
                            onClose={() => setModal(null)}
                        />
                    )}

                    {modal === 'holiday' && (
                        <div className="form-stack">
                            <label htmlFor="holiday-label">Libellé du jour férié</label>
                            <input id="holiday-label" placeholder="Ex. Fête nationale" value={holidayForm.label} onChange={(e) => setHolidayForm({ ...holidayForm, label: e.target.value })} />
                            <label htmlFor="holiday-date">Date</label>
                            <input id="holiday-date" type="date" value={holidayForm.date} onChange={(e) => setHolidayForm({ ...holidayForm, date: e.target.value })} />
                            <div className="modal-actions">
                                <button className="button button-quiet" onClick={() => setModal(null)}>Annuler</button>
                                <button className="button button-primary" onClick={addHoliday}>{editingHolidayDate ? 'Enregistrer les modifications' : 'Ajouter au calendrier'}</button>
                            </div>
                        </div>
                    )}
                </Modal>
            )}
        </div>
    );
}
