'use client';
import { useMemo, useState } from 'react';
import { CalendarDays, Pencil, Plus, Trash2 } from 'lucide-react';
import { PageTitle, Status, RecordDetailsModal } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate, holidayRegister } from '@/utils/navigationData';

export default function JoursFeriesDRH() {
    useDocumentTitle('Jours fériés · DRH');
    const { customHolidays, setCustomHolidays, requests, setModal, setEditingHolidayDate, setHolidayForm, record, notify } = useLeave();
    const [selectedHoliday, setSelectedHoliday] = useState(null);

    const entries = useMemo(() => [
        ...holidayRegister.map(([date, label, status]) => ({ date, label, status, builtIn: true })),
        ...customHolidays.map((item) => ({ ...item, status: Number(item.date.slice(0, 4)) > 2026 ? 'Provisoire · à confirmer' : 'Décrété', builtIn: false })),
    ].sort((a, b) => a.date.localeCompare(b.date)), [customHolidays]);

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

    const onDeleteHoliday = (holiday) => {
        if (!window.confirm(`Supprimer le jour férié « ${holiday.label} » ?`)) return;
        setCustomHolidays((items) => items.filter((item) => item.date !== holiday.date));
        record(`a supprimé le jour décrété ${holiday.label}`, { operation: 'delete', target: holiday.label });
        notify('Jour férié supprimé et opération journalisée.');
    };

    return (
        <>
            <PageTitle
                eyebrow="CALENDRIER NATIONAL · P39"
                title="Jours fériés & décrétés"
                subtitle="Gérez les jours fériés officiels et décrétés ayant un impact direct sur le calcul des reprises."
                action={
                    <button className="button button-primary" onClick={onAddHoliday}>
                        <Plus size={16} /> Ajouter un jour décrété
                    </button>
                }
            />

            <section className="card list-card">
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
                                <tr key={date} onClick={() => setSelectedHoliday({ date, label, status, builtIn })}>
                                    <td>{fmtDate(date)}</td>
                                    <td>
                                        <div className="person-cell">
                                            <span className="avatar avatar-soft"><CalendarDays size={15} /></span>
                                            <span><b>{label}</b><small>{builtIn ? 'Référence nationale' : 'Jour décrété'}</small></span>
                                        </div>
                                    </td>
                                    <td><Status status={status} /></td>
                                    <td>
                                        {!builtIn && (
                                            <div className="policy-actions">
                                                <button className="button button-quiet button-small" onClick={(e) => { e.stopPropagation(); onEditHoliday({ date, label }); }}><Pencil size={14} /></button>
                                                <button className="button button-quiet button-small" onClick={(e) => { e.stopPropagation(); onDeleteHoliday({ date, label }); }}><Trash2 size={14} /></button>
                                            </div>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            {selectedHoliday && (
                <RecordDetailsModal title="Détail du jour férié" record={selectedHoliday} onClose={() => setSelectedHoliday(null)} />
            )}
        </>
    );
}
