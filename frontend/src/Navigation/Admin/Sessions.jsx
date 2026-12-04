'use client';
import { useCallback, useEffect, useState } from 'react';
import { Clock3, Monitor, RefreshCw, ShieldCheck, Ban } from 'lucide-react';
import { PageTitle, RecordDetailsModal, Status } from '@/Component/ComposantsCommuns';
import { fetchAdminSessions, revokeAdminSession } from '@/api/admin/sessions';
import { extractApiError } from '@/api/auth';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const LIVE_SYNC_INTERVAL_MS = 15000;

const formatDuration = (seconds) => {
    const minutes = Math.max(0, Math.floor(seconds / 60));
    return minutes < 60 ? `${minutes} min` : `${Math.floor(minutes / 60)} h ${minutes % 60} min`;
};

export default function SessionsAdmin() {
    useDocumentTitle('Historique des connexions · Administration');
    const { notify, confirmAction } = useLeave();

    const [sessions, setSessions] = useState([]);
    const [stats, setStats] = useState({ total: 0, actives: 0, revoquees: 0 });
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 10, total: 0 });
    const [statusFilter, setStatusFilter] = useState(() => {
        if (typeof window !== 'undefined') {
            return localStorage.getItem('admin_sessions_statusFilter') || 'Tous';
        }
        return 'Tous';
    });
    const [query, setQuery] = useState(() => {
        if (typeof window !== 'undefined') {
            return localStorage.getItem('admin_sessions_query') || '';
        }
        return '';
    });
    const [page, setPage] = useState(() => {
        if (typeof window !== 'undefined') {
            return parseInt(localStorage.getItem('admin_sessions_page') || '1', 10);
        }
        return 1;
    });
    const [loading, setLoading] = useState(true);
    const [syncing, setSyncing] = useState(false);
    const [revoking, setRevoking] = useState(false);
    const [selectedSession, setSelectedSession] = useState(null);

    const loadSessions = useCallback(async ({ silent = false } = {}) => {
        if (silent) {
            setSyncing(true);
        } else {
            setLoading(true);
        }
        try {
            const res = await fetchAdminSessions({
                q: query.trim() || undefined,
                statut: statusFilter !== 'Tous' ? statusFilter : undefined,
                page,
                per_page: 10,
            });
            setSessions(res.items || []);
            setMeta(res.meta || { current_page: 1, last_page: 1, per_page: 10, total: 0 });
            setStats(res.stats || { total: 0, actives: 0, revoquees: 0 });
        } catch (err) {
            if (!silent) {
                notify(extractApiError(err, 'Impossible de charger les sessions.'), 'error');
            }
        } finally {
            setLoading(false);
            setSyncing(false);
        }
    }, [query, statusFilter, page, notify]);

    // Persistance des filtres dans localStorage
    useEffect(() => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('admin_sessions_query', query);
        }
    }, [query]);

    useEffect(() => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('admin_sessions_statusFilter', statusFilter);
        }
    }, [statusFilter]);

    useEffect(() => {
        if (typeof window !== 'undefined') {
            localStorage.setItem('admin_sessions_page', String(page));
        }
    }, [page]);

    useEffect(() => {
        loadSessions();
        const timer = setInterval(() => loadSessions({ silent: true }), LIVE_SYNC_INTERVAL_MS);
        const onFocus = () => loadSessions({ silent: true });
        window.addEventListener('focus', onFocus);
        return () => {
            clearInterval(timer);
            window.removeEventListener('focus', onFocus);
        };
    }, [loadSessions]);

    const handleRevokeSession = async (session) => {
        const userName = session.utilisateur_nom || 'cet utilisateur';
        const ok = await confirmAction({
            message: `Êtes-vous sûr de vouloir révoquer la session de ${userName} ?`,
            confirmLabel: 'Révoquer',
            tone: 'danger',
        });
        if (!ok) return;

        setRevoking(true);
        try {
            const res = await revokeAdminSession(session.id);
            notify(res?.message || 'Session révoquée avec succès.', 'success');
            await loadSessions({ silent: true });
        } catch (err) {
            notify(extractApiError(err, 'Impossible de révoquer la session.'), 'error');
        } finally {
            setRevoking(false);
        }
    };

    const activeCount = stats.actives || 0;

    return (
        <>
            <PageTitle
                eyebrow="ADMINISTRATION · SESSIONS"
                title="Historique des connexions"
                subtitle="Suivez les sessions ouvertes, leur navigateur, leur durée et leur état."
            />

            <div className="stats-grid">
                <div className="card stat-card">
                    <div className="stat-top">
                        <span>Sessions en ligne</span>
                        <span className="stat-icon green"><Monitor size={18} /></span>
                    </div>
                    <strong>{activeCount}</strong>
                    <span className="stat-note">Comptes actuellement connectés</span>
                </div>
                <div className="card stat-card">
                    <div className="stat-top">
                        <span>Connexions récentes</span>
                        <span className="stat-icon lavender"><Clock3 size={18} /></span>
                    </div>
                    <strong>{stats.total}</strong>
                    <span className="stat-note">Total des sessions enregistrées</span>
                </div>
                <div className="card stat-card">
                    <div className="stat-top">
                        <span>Sessions révoquées</span>
                        <span className="stat-icon amber"><ShieldCheck size={18} /></span>
                    </div>
                    <strong>{stats.revoquees}</strong>
                    <span className="stat-note">Sessions terminées par admin</span>
                </div>
            </div>

            <section className="card list-card">
                <div className="list-controls">
                    <div>
                        <h2>Sessions utilisateurs</h2>
                        <p className="muted">{meta.total} session(s) du mois en cours · 10 par page</p>
                    </div>
                    <div className="list-tools">
                        <select
                            value={statusFilter}
                            onChange={(e) => {
                                setStatusFilter(e.target.value);
                                setPage(1);
                            }}
                            aria-label="Filtrer par statut"
                            style={{ minHeight: 35, borderRadius: 9, border: "1px solid var(--line)", padding: "0 10px", background: "var(--surface)", color: "var(--ink)", fontSize: 11 }}
                        >
                            <option value="Tous">Tous les statuts</option>
                            <option value="actif">En ligne</option>
                            <option value="revoque">Révoquées</option>
                        </select>
                        <button
                            type="button"
                            className="button button-quiet button-small"
                            onClick={() => loadSessions({ silent: true })}
                            title="Actualiser maintenant"
                        >
                            <RefreshCw size={14} className={syncing ? "spin" : ""} /> Actualiser
                        </button>
                    </div>
                </div>

                <div className="table-scroll">
                    {loading ? (
                        <p className="muted" style={{ padding: 16 }}>Chargement des sessions...</p>
                    ) : sessions.length === 0 ? (
                        <p className="muted" style={{ padding: 16 }}>Aucune session trouvée.</p>
                    ) : (
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th>UTILISATEUR</th>
                                    <th>NAVIGATEUR / IP</th>
                                    <th>CONNECTÉ DEPUIS</th>
                                    <th>DURÉE</th>
                                    <th>ÉTAT</th>
                                    <th style={{ textAlign: 'right' }}>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                {sessions.map((session) => (
                                    <tr
                                        key={session.id}
                                        tabIndex={0}
                                        aria-label={`Ouvrir la session de ${session.utilisateur_nom}`}
                                        onClick={() => setSelectedSession(session)}
                                        onKeyDown={(event) => {
                                            if (event.key === 'Enter' || event.key === ' ') {
                                                event.preventDefault();
                                                setSelectedSession(session);
                                            }
                                        }}
                                    >
                                        <td>
                                            <div className="person-cell">
                                                <span className="avatar avatar-soft">
                                                    {session.utilisateur_nom.split(/\s+/).map((p) => p[0]).join('').slice(0, 2).toUpperCase()}
                                                </span>
                                                <span>
                                                    <b>{session.utilisateur_nom}</b>
                                                    <small>{session.utilisateur_role} · {session.utilisateur_email || 'compte de démonstration'}</small>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            {session.navigateur}
                                            <small className="session-device">{session.adresse_ip || 'IP non renseignée'}</small>
                                        </td>
                                        <td>{session.debut ? new Date(session.debut).toLocaleString('fr-FR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '—'}</td>
                                        <td>{formatDuration(session.duree_secondes)}</td>
                                        <td>
                                            <span className={`status ${session.statut === 'En ligne' ? 'success' : 'error'}`}>
                                                <i />
                                                {session.statut === 'En ligne' ? 'En ligne' : 'Déconnecté'}
                                            </span>
                                        </td>
                                        <td style={{ textAlign: 'right', whiteSpace: 'nowrap' }}>
                                            {session.statut === 'En ligne' && (
                                                <button
                                                    type="button"
                                                    className="button button-quiet button-small"
                                                    onClick={(e) => { e.stopPropagation(); handleRevokeSession(session); }}
                                                    title="Révoquer cette session"
                                                    disabled={revoking}
                                                >
                                                    <Ban size={13} />
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {meta.last_page > 1 && (
                    <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", padding: "12px 16px", borderTop: "1px solid var(--line)" }}>
                        <span className="muted" style={{ fontSize: 11 }}>
                            Page {meta.current_page} sur {meta.last_page}
                        </span>
                        <div style={{ display: 'flex', gap: 8 }}>
                            <button
                                type="button"
                                className="button button-quiet button-small"
                                disabled={meta.current_page <= 1}
                                onClick={() => setPage((p) => Math.max(1, p - 1))}
                            >
                                Précédent
                            </button>
                            <button
                                type="button"
                                className="button button-quiet button-small"
                                disabled={meta.current_page >= meta.last_page}
                                onClick={() => setPage((p) => Math.min(meta.last_page, p + 1))}
                            >
                                Suivant
                            </button>
                        </div>
                    </div>
                )}
            </section>

            {selectedSession && (
                <RecordDetailsModal
                    title="Détail de la session"
                    record={{
                        'Utilisateur': selectedSession.utilisateur_nom,
                        'Email': selectedSession.utilisateur_email || '—',
                        'Rôle': selectedSession.utilisateur_role || '—',
                        'Adresse IP': selectedSession.adresse_ip || '—',
                        'Navigateur': selectedSession.navigateur || '—',
                        'Début de session': selectedSession.debut ? new Date(selectedSession.debut).toLocaleString('fr-FR') : '—',
                        'Dernière activité': selectedSession.derniere_activite ? new Date(selectedSession.derniere_activite).toLocaleString('fr-FR') : '—',
                        'Expiration': selectedSession.expire_le ? new Date(selectedSession.expire_le).toLocaleString('fr-FR') : '—',
                        'Statut': selectedSession.statut,
                        'Durée': formatDuration(selectedSession.duree_secondes),
                        'Révoquée le': selectedSession.revoquee_le ? new Date(selectedSession.revoquee_le).toLocaleString('fr-FR') : '—',
                        'Révoquée par': selectedSession.revoquee_par_nom || '—',
                    }}
                    onClose={() => setSelectedSession(null)}
                />
            )}
        </>
    );
}
