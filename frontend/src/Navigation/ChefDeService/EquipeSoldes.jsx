'use client';
import { useMemo, useState } from 'react';
import { Search } from 'lucide-react';
import { PageTitle, Status, Modal } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function EquipeSoldesChef() {
    useDocumentTitle('Équipe & soldes · Chef de service');
    const { agents, query, setQuery } = useLeave();
    const [selectedAgent, setSelectedAgent] = useState(null);

    const filtered = useMemo(() => agents.filter((agent) => [
        agent.name, agent.department, agent.job
    ].filter(Boolean).join(' ').toLowerCase().includes(query.toLowerCase())), [agents, query]);

    return (
        <>
            <PageTitle
                eyebrow="PÉRIMÈTRE DU SERVICE"
                title="Équipe & soldes de congé"
                subtitle="Consultez les soldes restants et les droits à congé des agents de votre service."
            />

            <div className="card list-card">
                <div className="list-controls">
                    <div className="search-field">
                        <Search size={16} />
                        <input
                            placeholder="Rechercher un membre de l'équipe…"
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
                                <th>POSTE</th>
                                <th>ANCIENNETÉ</th>
                                <th>SOLDE RESTANT</th>
                                <th>ÉTAT</th>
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
                                            <span><b>{agent.name}</b><small>{agent.department}</small></span>
                                        </div>
                                    </td>
                                    <td>{agent.job || 'Agent'}</td>
                                    <td>{agent.seniority || '—'}</td>
                                    <td><b>{agent.balance ?? 0}</b> jours</td>
                                    <td><Status status="En poste" /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {selectedAgent && (
                <Modal title={`Agent · ${selectedAgent.name}`} onClose={() => setSelectedAgent(null)}>
                    <div className="form-stack">
                        <dl className="agent-profile-facts">
                            <div className="agent-profile-fact"><dt>Nom</dt><dd>{selectedAgent.name}</dd></div>
                            <div className="agent-profile-fact"><dt>Service</dt><dd>{selectedAgent.department}</dd></div>
                            <div className="agent-profile-fact"><dt>Fonction</dt><dd>{selectedAgent.job}</dd></div>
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
