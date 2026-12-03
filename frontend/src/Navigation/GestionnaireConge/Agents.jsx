'use client';
import { useMemo, useState } from 'react';
import { ArrowDownToLine, Plus, Search } from 'lucide-react';
import { PageTitle, Status, Modal } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function AgentsGestionnaire() {
    useDocumentTitle('Agents · Gestionnaire des congés');
    const { agents, addAgentFromRegister, query, setQuery, notify } = useLeave();
    const [selectedAgent, setSelectedAgent] = useState(null);
    const [modal, setModal] = useState(null);
    const [formDraft, setFormDraft] = useState({ name: '', department: 'Exploitation', job: '', balance: 18 });

    const filtered = useMemo(() => agents.filter((agent) => [
        agent.name, agent.matricule, agent.department, agent.job
    ].filter(Boolean).join(' ').toLowerCase().includes(query.toLowerCase())), [agents, query]);

    return (
        <>
            <PageTitle
                eyebrow="ESPACE GESTIONNAIRE"
                title="Agents & soldes de congé"
                subtitle="Consultez les effectifs, vérifiez les soldes disponibles et enregistrez les nouveaux arrivants."
                action={
                    <button className="button button-primary" onClick={() => { setFormDraft({ name: '', department: 'Exploitation', job: '', balance: 18 }); setModal('create'); }}>
                        <Plus size={16} /> Ajouter un agent
                    </button>
                }
            />

            <div className="card list-card">
                <div className="list-controls">
                    <div className="search-field">
                        <Search size={16} />
                        <input
                            placeholder="Rechercher par nom ou service…"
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
                                <th>SERVICE</th>
                                <th>FONCTION</th>
                                <th>SOLDE DISPONIBLE</th>
                                <th>STATUT</th>
                            </tr>
                        </thead>
                        <tbody>
                            {filtered.map((agent) => (
                                <tr
                                    key={agent.name}
                                    tabIndex={0}
                                    aria-label={`Ouvrir la fiche de ${agent.name}`}
                                    onClick={() => { setSelectedAgent(agent); setModal('details'); }}
                                >
                                    <td>
                                        <div className="person-cell">
                                            <span className="avatar avatar-soft">{agent.initials || agent.name.slice(0, 2).toUpperCase()}</span>
                                            <span><b>{agent.name}</b><small>{agent.matricule || 'Sans matricule'}</small></span>
                                        </div>
                                    </td>
                                    <td>{agent.department || 'Non affecté'}</td>
                                    <td>{agent.job || 'Non renseigné'}</td>
                                    <td><b>{agent.balance ?? 0}</b> jours</td>
                                    <td><Status status="Actif" /></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {modal === 'details' && selectedAgent && (
                <Modal title={`Fiche Agent · ${selectedAgent.name}`} onClose={() => setModal(null)}>
                    <div className="form-stack">
                        <dl className="agent-profile-facts">
                            <div className="agent-profile-fact"><dt>Nom</dt><dd>{selectedAgent.name}</dd></div>
                            <div className="agent-profile-fact"><dt>Service</dt><dd>{selectedAgent.department}</dd></div>
                            <div className="agent-profile-fact"><dt>Fonction</dt><dd>{selectedAgent.job}</dd></div>
                            <div className="agent-profile-fact"><dt>Solde disponible</dt><dd>{selectedAgent.balance} jours</dd></div>
                        </dl>
                        <div className="modal-actions">
                            <button className="button button-quiet" onClick={() => setModal(null)}>Fermer</button>
                        </div>
                    </div>
                </Modal>
            )}

            {modal === 'create' && (
                <Modal title="Ajouter un nouvel agent" onClose={() => setModal(null)}>
                    <div className="form-stack">
                        <label>Nom complet</label>
                        <input value={formDraft.name} onChange={(e) => setFormDraft({ ...formDraft, name: e.target.value })} placeholder="Ex. Paul Nguema" />
                        <label>Direction / Service</label>
                        <select value={formDraft.department} onChange={(e) => setFormDraft({ ...formDraft, department: e.target.value })}>
                            {['Exploitation', 'Commercial', 'Technique', 'Support', 'Finance'].map((d) => <option key={d}>{d}</option>)}
                        </select>
                        <label>Fonction</label>
                        <input value={formDraft.job} onChange={(e) => setFormDraft({ ...formDraft, job: e.target.value })} placeholder="Ex. Gestionnaire" />
                        <label>Solde d'ouverture (jours)</label>
                        <input type="number" min="0" value={formDraft.balance} onChange={(e) => setFormDraft({ ...formDraft, balance: Number(e.target.value) })} />
                        <div className="modal-actions">
                            <button className="button button-quiet" onClick={() => setModal(null)}>Annuler</button>
                            <button
                                className="button button-primary"
                                onClick={() => {
                                    if (formDraft.name.trim().length < 3) {
                                        notify('Saisissez au moins 3 caractères pour le nom.', 'error');
                                        return;
                                    }
                                    addAgentFromRegister(formDraft);
                                    setModal(null);
                                }}
                            >
                                Créer la fiche
                            </button>
                        </div>
                    </div>
                </Modal>
            )}
        </>
    );
}
