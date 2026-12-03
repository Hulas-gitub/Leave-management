'use client';
import { useMemo, useState } from 'react';
import { ArrowDownToLine, Plus, Search, Users } from 'lucide-react';
import { PageTitle, Status, Modal } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function AgentsDRH() {
    useDocumentTitle('Agents · DRH');
    const { agents, addAgentFromRegister, updateAgentFromRegister, query, setQuery, notify } = useLeave();
    const [selectedAgent, setSelectedAgent] = useState(null);
    const [modal, setModal] = useState(null);
    const [formDraft, setFormDraft] = useState({ name: '', department: 'Exploitation', job: '', balance: 18, hireDate: '', matricule: '' });

    const filtered = useMemo(() => agents.filter((agent) => [
        agent.name, agent.matricule, agent.civilite, agent.direction, agent.department, agent.job
    ].filter(Boolean).join(' ').toLowerCase().includes(query.toLowerCase())), [agents, query]);

    const handleDownloadCsv = () => {
        const rows = [
            ['Matricule', 'Civilité', 'Nom complet', 'Direction / agence', 'Service', 'Fonction', 'Date d’embauche', 'Solde disponible'],
            ...filtered.map((a) => [a.matricule || '', a.civilite || '', a.name, a.direction || '', a.department || '', a.job || '', a.hireDate || '', `${a.balance ?? 0} jours`]),
        ];
        const csv = rows.map((r) => r.map((c) => `"${String(c).replaceAll('"', '""')}"`).join(';')).join('\n');
        const url = URL.createObjectURL(new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'registre-agents-drh.csv';
        link.click();
        URL.revokeObjectURL(url);
    };

    return (
        <>
            <PageTitle
                eyebrow="GESTION DES RESSOURCES HUMAINES"
                title="Registre du personnel"
                subtitle="Consultez les fiches des agents, suivez l'ancienneté, les soldes et gérez les droits."
                action={
                    <button className="button button-primary" onClick={() => { setFormDraft({ name: '', department: 'Exploitation', job: '', balance: 18, hireDate: '', matricule: '' }); setModal('create'); }}>
                        <Plus size={16} /> Ajouter un agent
                    </button>
                }
            />

            <div className="card list-card">
                <div className="list-controls">
                    <div className="search-field">
                        <Search size={16} />
                        <input
                            placeholder="Rechercher par nom, matricule ou service…"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                        />
                    </div>
                    <div className="list-tools">
                        <button className="button button-quiet" onClick={handleDownloadCsv}>
                            <ArrowDownToLine size={15} /> Exporter CSV
                        </button>
                    </div>
                </div>

                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>AGENT</th>
                                <th>DIRECTION / SERVICE</th>
                                <th>FONCTION</th>
                                <th>ANCIENNETÉ</th>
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
                                            <span>
                                                <b>{agent.name}</b>
                                                <small>{agent.matricule || 'Sans matricule'}</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td>{agent.department || 'Non affecté'}</td>
                                    <td>{agent.job || 'Non renseigné'}</td>
                                    <td>{agent.seniority || '—'}</td>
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
                        <div className="agent-profile-hero">
                            <span className="avatar avatar-soft avatar-large">{selectedAgent.initials}</span>
                            <div>
                                <h3>{selectedAgent.name}</h3>
                                <p>{selectedAgent.job} · {selectedAgent.department}</p>
                            </div>
                        </div>
                        <dl className="agent-profile-facts">
                            <div className="agent-profile-fact"><dt>Matricule</dt><dd>{selectedAgent.matricule || 'Non renseigné'}</dd></div>
                            <div className="agent-profile-fact"><dt>Direction</dt><dd>{selectedAgent.department}</dd></div>
                            <div className="agent-profile-fact"><dt>Solde actuel</dt><dd>{selectedAgent.balance} jours</dd></div>
                            <div className="agent-profile-fact"><dt>Ancienneté</dt><dd>{selectedAgent.seniority || 'Non renseignée'}</dd></div>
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
