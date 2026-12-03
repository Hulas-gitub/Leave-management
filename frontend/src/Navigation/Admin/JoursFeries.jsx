'use client';
import { useMemo, useState } from 'react';
import { CalendarDays, Pencil, Plus, Trash2 } from 'lucide-react';
import { PageTitle, RecordDetailsModal, Status } from '@/Component/ComposantsCommuns';
import { fmtDate, holidayRegister } from '@/utils/navigationData';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function JoursFeriesAdmin() {
    useDocumentTitle('Jours fériés · Administration');
    const { customHolidays, setCustomHolidays, requests, setModal, setEditingHolidayDate, setHolidayForm, record, notify, confirmAction } = useLeave();
    const [showImpacts, setShowImpacts] = useState(false);
    const [selectedHoliday, setSelectedHoliday] = useState(null);

    const entries = useMemo(() => [
        ...holidayRegister.map(([date, label, status]) => ({ date, label, status, builtIn: true })),
        ...customHolidays.map((item) => ({ ...item, status: Number(item.date.slice(0, 4)) > 2026 ? 'Provisoire · à confirmer' : 'Décrété', builtIn: false })),
    ].sort((a, b) => a.date.localeCompare(b.date)), [customHolidays]);

    const impactedIds = new Set(customHolidays.flatMap((item) => item.impacted || []));
    const impactedRequests = requests.filter((r) => impactedIds.has(r.id));
    const confirmedCount = holidayRegister.filter(([, , status]) => status === 'Confirmé').length;
    const provisionalCount = holidayRegister.filter(([, , status]) => status === 'Provisoire').length;

    const onAddHoliday = () => {
        setEditingHolidayDate(null);
        setHolidayForm({ date: '', label: '' });
        setModal('holiday');
    };

    const onEditHoliday = (holiday) => {
        setEditingHolidayDate(holiday.date);
        setHolidayForm({ date: holiday.date, label: holiday.label });
        setModal('holiday');
    };

    const onDeleteHoliday = async (holiday) => {
        const ok = await confirmAction({
            message: `Êtes-vous sûr de vouloir supprimer le jour férié « ${holiday.label} » ?`,
            confirmLabel: 'Supprimer',
            tone: 'danger',
        });
        if (!ok) return;
        setCustomHolidays((items) => items.filter((item) => item.date !== holiday.date));
        record(`a supprimé le jour décrété ${holiday.label}`, { operation: 'delete', target: holiday.label });
        notify('Jour férié supprimé et opération journalisée.');
    };

    return (
        <>
            <PageTitle
                eyebrow="CALENDRIER NATIONAL · P39"
                title="Jours fériés"
                subtitle="Calendrier gabonais de référence. Les jours décrétés impactent les congés approuvés."
                action={
                    <button className="button button-primary" onClick={onAddHoliday}>
                        <Plus size={16} /> Jour férié ou décrété · M15
                    </button>
                }
            />

            <div className="stats-inline">
                <span><b>{confirmedCount}</b> jours confirmés · 2026</span>
                <span><b>{provisionalCount}</b> jours provisoires · 2027</span>
                <span>{customHolidays.length} jour(s) décrété(s) dans cette session</span>
            </div>

            <section className="card list-card">
                <div className="list-controls">
                    <div>
                        <h2>Calendrier des jours fériés</h2>
                        <p className="muted">Les dates 2027 restent provisoires dans l’attente de confirmation officielle.</p>
                    </div>
                    <div className="list-tools">
                        <button className="button button-primary button-small" onClick={onAddHoliday}>
                            <Plus size={15} /> Ajouter un jour
                        </button>
                        <button className="button button-quiet" onClick={() => setShowImpacts((v) => !v)}>
                            Voir les congés impactés · M27
                        </button>
                    </div>
                </div>

                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>JOUR FÉRIÉ</th>
                                <th>STATUT</th>
                                <th>GESTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            {entries.map(({ date, label, status, builtIn }) => (
                                <tr
                                    key={date}
                                    tabIndex={0}
                                    aria-label={`Ouvrir la fiche du jour férié ${label}`}
                                    onClick={() => setSelectedHoliday({ date, label, status, builtIn })}
                                    onKeyDown={(event) => {
                                        if (event.key === 'Enter' || event.key === ' ') {
                                            event.preventDefault();
                                            setSelectedHoliday({ date, label, status, builtIn });
                                        }
                                    }}
                                >
                                    <td>{fmtDate(date)}</td>
                                    <td>
                                        <div className="person-cell">
                                            <span className="avatar avatar-soft"><CalendarDays size={15} /></span>
                                            <span>
                                                <b>{label}</b>
                                                <small>{builtIn ? 'Calendrier de référence' : 'Jour décrété · modifiable'}</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td><Status status={status} /></td>
                                    <td>
                                        {!builtIn && (
                                            <div className="policy-actions">
                                                <button
                                                    className="button button-quiet button-small"
                                                    aria-label={`Modifier ${label}`}
                                                    onClick={(e) => { e.stopPropagation(); onEditHoliday({ date, label }); }}
                                                >
                                                    <Pencil size={14} />
                                                </button>
                                                <button
                                                    className="button button-quiet button-small"
                                                    aria-label={`Supprimer ${label}`}
                                                    onClick={(e) => { e.stopPropagation(); onDeleteHoliday({ date, label }); }}
                                                >
                                                    <Trash2 size={14} />
                                                </button>
                                            </div>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            {showImpacts && (
                <section className="card list-card">
                    <div className="section-head">
                        <div>
                            <h2>Demandes à réexaminer</h2>
                            <p>Congés approuvés qui chevauchent un jour décrété</p>
                        </div>
                        <span className="status neutral">{impactedRequests.length} dossier(s)</span>
                    </div>
                    {impactedRequests.length ? (
                        impactedRequests.map((request) => (
                            <div className="history-row" key={request.id}>
                                <span><b>{request.employee}</b><small>{request.id} · {request.department}</small></span>
                                <Status status={request.status} />
                            </div>
                        ))
                    ) : (
                        <div className="empty-state">
                            <CalendarDays size={22} />
                            <b>Aucun congé impacté</b>
                            <span>Les modifications du calendrier apparaîtront ici.</span>
                        </div>
                    )}
                </section>
            )}

            {selectedHoliday && (
                <RecordDetailsModal
                    title="Fiche du jour férié"
                    record={selectedHoliday}
                    onClose={() => setSelectedHoliday(null)}
                />
            )}
        </>
    );
}
