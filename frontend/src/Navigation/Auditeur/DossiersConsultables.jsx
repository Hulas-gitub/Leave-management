'use client';
import { Search, Filter, FileText } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate } from '@/utils/navigationData';

export default function DossiersConsultablesAuditeur() {
    useDocumentTitle('Dossiers consultables · Auditeur');
    const { filteredRequests, query, setQuery, filter, setFilter, setModal, setSelected } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="MISSION D’AUDIT · CONSULTATION"
                title="Dossiers consultables"
                subtitle="Périmètre de consultation défini par la DRH. Accès en lecture seule strictement journalisé."
            />

            <div className="stats-inline">
                <span><b>{filteredRequests.length}</b> dossiers accessibles</span>
                <span><b>{filteredRequests.filter((item) => item.status === 'Approuvée').length}</b> validés</span>
            </div>

            <div className="card list-card">
                <div className="list-controls">
                    <div className="search-field">
                        <Search size={16} />
                        <input
                            placeholder="Rechercher une référence ou un service…"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                        />
                    </div>
                    <div className="list-tools">
                        <select aria-label="Filtrer les dossiers" value={filter} onChange={(e) => setFilter(e.target.value)}>
                            <option>Toutes</option>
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
                                    aria-label={`Ouvrir la consultation de ${request.id}`}
                                    onClick={() => { setSelected(request); setModal('details'); }}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter' || e.key === ' ') {
                                            e.preventDefault();
                                            setSelected(request);
                                            setModal('details');
                                        }
                                    }}
                                >
                                    <td><span className="reference-link">{request.id}</span></td>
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
                                        <button className="icon-button tiny" title="Consulter" onClick={(e) => { e.stopPropagation(); setSelected(request); setModal('details'); }}>
                                            <FileText size={15} />
                                        </button>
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
