'use client';
import { useMemo, useState } from 'react';
import { Search } from 'lucide-react';
import { PageTitle, Status, Modal } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function DossiersAgentsPaie() {
    useDocumentTitle('Dossiers des agents · Paie');
    const { agents, query, setQuery } = useLeave();
    const [selectedAgent, setSelectedAgent] = useState(null);

    const filtered = useMemo(() => agents.filter((agent) => [
        agent.name, agent.matricule, agent.department, agent.job
    ].filter(Boolean).join(' ').toLowerCase().includes(query.toLowerCase())), [agents, query]);

    return (
        <>
            <PageTitle
                eyebrow="CONSULTATION PAIE"
                title="Dossiers des agents"
                subtitle="Consultez les soldes de congé et les informations administratives utiles à la paie."
            />

            <div className="card list-card">
                <div className="list-controls">
                    <div className="search-field">
                        <Search size={16} />
                        <input
                            placeholder="Rechercher par nom ou matricule…"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                        />
                    </div>
                </div>

                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>AGENT</th>
                                <th>MATRICULE</th>
                                <th>DIRECTION</th>
                                <th>SOLDE DE CONGÉ</th>
                                <th>STATUT PAIE</th>
                            </tr>
                        </thead>
                        <tbody>
                            {filtered.map((agent) => (
                                <tr
                                    key={agent.name}
                                    tabIndex={0}
                                    aria-label={`Consulter ${agent.name}`}
                                    onClick={() => setSelectedAgent(agent)}
                                >
                                    <td>
                                        <div className="person-cell">
                                            <span className="avatar avatar-soft">{agent.initials || agent.name.slice(0, 2).toUpperCase()}</span>
                                            <span><b>{agent.name}</b><small>{agent.job}</small></span>
                                        </div>
                                    </td>
                                    <td>{agent.matricule || 'Non renseigné'}</td>
                                    <td>{agent.department || 'Exploitation'}</td>
                                    <td><b>{agent.balance ?? 0}</b> jours</td>
                                    <td><Status status="Vérifié" /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {selectedAgent && (
                <Modal title={`Fiche Agent · ${selectedAgent.name}`} onClose={() => setSelectedAgent(null)}>
                    <div className="form-stack">
                        <dl className="agent-profile-facts">
                            <div className="agent-profile-fact"><dt>Nom</dt><dd>{selectedAgent.name}</dd></div>
                            <div className="agent-profile-fact"><dt>Matricule</dt><dd>{selectedAgent.matricule || '—'}</dd></div>
                            <div className="agent-profile-fact"><dt>Service</dt><dd>{selectedAgent.department}</dd></div>
                            <div className="agent-profile-fact"><dt>Solde disponible</dt><dd>{selectedAgent.balance} jours</dd></div>
                        </dl>
                        <div className="modal-actions">
                            <button className="button button-quiet" onClick={() => setSelectedAgent(null)}>Fermer</button>
                        </div>
                    </div>
                </Modal>
            )}
        </>
    );
}
