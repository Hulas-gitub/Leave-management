'use client';
import { Search, Filter, Plus, FileText, Check } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate } from '@/utils/navigationData';

export default function DemandesCongeDRH() {
    useDocumentTitle('Demandes de congé · DRH');
    const { filteredRequests, query, setQuery, filter, setFilter, setModal, setSelected, approveRequest } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="SUIVI & APPROBATION DRH"
                title="Demandes de congé"
                subtitle="Consultez l'ensemble des dossiers, vérifiez les pièces justificatives et suivez leur statut."
                action={
                    <button className="button button-primary" onClick={() => setModal('request')}>
                        <Plus size={17} /> Nouvelle demande
                    </button>
                }
            />

            <div className="stats-inline">
                <span><b>{filteredRequests.length}</b> dossiers affichés</span>
                <span><b>{filteredRequests.filter((item) => !['Approuvée', 'Refusée'].includes(item.status)).length}</b> en cours</span>
                <span><b>{filteredRequests.filter((item) => item.status === 'Approuvée').length}</b> approuvées</span>
            </div>

            <div className="card list-card">
                <div className="list-controls">
                    <div className="search-field">
                        <Search size={16} />
                        <input
                            placeholder="Rechercher un agent ou une référence…"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                        />
                    </div>
                    <div className="list-tools">
                        <select aria-label="Filtrer les demandes" value={filter} onChange={(e) => setFilter(e.target.value)}>
                            <option>Toutes</option>
                            <option>En cours</option>
                            <option>En attente DRH</option>
                            <option>À valider · niveau 1</option>
                            <option>Approuvée</option>
                            <option>Refusée</option>
                        </select>
                        <button className="button button-quiet" onClick={() => { setQuery(''); setFilter('Toutes'); }}>
                            <Filter size={15} /> Réinitialiser
                        </button>
                    </div>
                </div>

                <div className="table-scroll">
                    <table className="data-table request-list-table">
                        <thead>
                            <tr>
                                <th>RÉFÉRENCE</th>
                                <th>AGENT</th>
                                <th>TYPE</th>
                                <th>DATE DE DÉPART</th>
                                <th>DURÉE</th>
                                <th>STATUT</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            {filteredRequests.map((request) => (
                                <tr
                                    key={request.id}
                                    tabIndex={0}
                                    aria-label={`Ouvrir la demande de ${request.employee}`}
                                    onClick={() => { setSelected(request); setModal('details'); }}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter' || e.key === ' ') {
                                            e.preventDefault();
                                            setSelected(request);
                                            setModal('details');
                                        }
                                    }}
                                >
                                    <td>
                                        <button className="reference-link" onClick={(e) => { e.stopPropagation(); setSelected(request); setModal('details'); }}>
                                            {request.id}
                                        </button>
                                    </td>
                                    <td>
                                        <div className="person-cell">
                                            <span className="avatar avatar-soft">{request.initials}</span>
                                            <span>
                                                <b>{request.employee}</b>
                                                <small>{request.department}</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td>{request.type}</td>
                                    <td>{fmtDate(request.start)}</td>
                                    <td>{request.days} jours</td>
                                    <td><Status status={request.status} /></td>
                                    <td>
                                        <div className="row-actions">
                                            <button className="icon-button tiny" title="Consulter" onClick={(e) => { e.stopPropagation(); setSelected(request); setModal('details'); }}>
                                                <FileText size={15} />
                                            </button>
                                            {request.status === 'En attente DRH' && (
                                                <button className="icon-button tiny approve-icon" title="Approuver" onClick={(e) => { e.stopPropagation(); approveRequest(request); }}>
                                                    <Check size={15} />
                                                </button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}
