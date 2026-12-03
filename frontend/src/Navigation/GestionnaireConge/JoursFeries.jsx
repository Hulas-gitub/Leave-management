'use client';
import { useMemo, useState } from 'react';
import { CalendarDays } from 'lucide-react';
import { PageTitle, Status, RecordDetailsModal } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate, holidayRegister } from '@/utils/navigationData';

export default function JoursFeriesGestionnaire() {
    useDocumentTitle('Jours fériés · Gestionnaire des congés');
    const { customHolidays } = useLeave();
    const [selectedHoliday, setSelectedHoliday] = useState(null);

    const entries = useMemo(() => [
        ...holidayRegister.map(([date, label, status]) => ({ date, label, status, builtIn: true })),
        ...customHolidays.map((item) => ({ ...item, status: 'Décrété', builtIn: false })),
    ].sort((a, b) => a.date.localeCompare(b.date)), [customHolidays]);

    return (
        <>
            <PageTitle
                eyebrow="CALENDRIER"
                title="Jours fériés"
                subtitle="Consultez les dates des jours fériés et chômés pour les décomptes d'absence."
            />

            <section className="card list-card">
                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>JOUR FÉRIÉ</th>
                                <th>STATUT</th>
                            </tr>
                        </thead>
                        <tbody>
                            {entries.map(({ date, label, status, builtIn }) => (
                                <tr key={date} onClick={() => setSelectedHoliday({ date, label, status, builtIn })}>
                                    <td>{fmtDate(date)}</td>
                                    <td><b>{label}</b></td>
                                    <td><Status status={status} /></td>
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
