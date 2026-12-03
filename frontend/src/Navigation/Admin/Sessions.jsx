'use client';
import { useState } from 'react';
import { Clock3, Monitor, ShieldCheck } from 'lucide-react';
import { PageTitle, RecordDetailsModal, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const formatDuration = (seconds) => {
    const minutes = Math.max(0, Math.floor(seconds / 60));
    return minutes < 60 ? `${minutes} min` : `${Math.floor(minutes / 60)} h ${minutes % 60} min`;
};

export default function SessionsAdmin() {
    useDocumentTitle('Historique des connexions · Administration');
    const { sessions } = useLeave();
    const [selectedSession, setSelectedSession] = useState(null);
    const activeCount = sessions.filter((s) => s.status === 'En ligne').length;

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
                    <strong>{sessions.length}</strong>
                    <span className="stat-note">Historique de démonstration</span>
                </div>
                <div className="card stat-card">
                    <div className="stat-top">
                        <span>Surveillance</span>
                        <span className="stat-icon amber"><ShieldCheck size={18} /></span>
                    </div>
                    <strong>Active</strong>
                    <span className="stat-note">Événements de session horodatés</span>
                </div>
            </div>

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Sessions utilisateurs</h2>
                        <p>Compte, navigateur et temps de présence observé</p>
                    </div>
                    <span className="status success"><i /> {activeCount} actif{activeCount === 1 ? '' : 's'}</span>
                </div>

                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>UTILISATEUR</th>
                                <th>NAVIGATEUR / APPAREIL</th>
                                <th>CONNECTÉ DEPUIS</th>
                                <th>DURÉE</th>
                                <th>ÉTAT</th>
                            </tr>
                        </thead>
                        <tbody>
                            {sessions.map((session) => (
                                <tr
                                    key={session.id}
                                    tabIndex={0}
                                    aria-label={`Ouvrir la session de ${session.name}`}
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
                                                {session.name.split(/\s+/).map((p) => p[0]).join('').slice(0, 2).toUpperCase()}
                                            </span>
                                            <span>
                                                <b>{session.name}</b>
                                                <small>{session.role} · {session.email || 'compte de démonstration'}</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        {session.browser}
                                        <small className="session-device">{session.device || 'Appareil non renseigné'}</small>
                                    </td>
                                    <td>{session.connectedAt}</td>
                                    <td>{formatDuration(session.durationSeconds)}</td>
                                    <td><Status status={session.status} /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            {selectedSession && (
                <RecordDetailsModal
                    title="Détail de la session"
                    record={selectedSession}
                    onClose={() => setSelectedSession(null)}
                />
            )}
        </>
    );
}
