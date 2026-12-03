'use client';
import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate } from '@/utils/navigationData';

export default function CalendrierAbsencesGestionnaire() {
    useDocumentTitle('Calendrier des absences · Gestionnaire des congés');
    const { requests, month, year, setMonth, setYear, setSelected, setModal } = useLeave();

    const monthName = new Date(year, month, 1).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
    const activeLeaves = requests.filter((r) => {
        const d = new Date(`${r.start}T12:00:00`);
        return d.getMonth() === month && d.getFullYear() === year;
    });

    const prevMonth = () => {
        if (month === 0) { setMonth(11); setYear(year - 1); }
        else { setMonth(month - 1); }
    };

    const nextMonth = () => {
        if (month === 11) { setMonth(0); setYear(year + 1); }
        else { setMonth(month + 1); }
    };

    return (
        <>
            <PageTitle
                eyebrow="ESPACE TRAITEMENT"
                title="Calendrier des absences"
                subtitle="Visualisez les départs de chaque agent et préparez les dates de reprise."
            />

            <section className="card list-card">
                <div className="list-controls">
                    <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
                        <button className="icon-button" onClick={prevMonth} aria-label="Mois précédent"><ChevronLeft size={18} /></button>
                        <h2 style={{ textTransform: 'capitalize', margin: 0 }}>{monthName}</h2>
                        <button className="icon-button" onClick={nextMonth} aria-label="Mois suivant"><ChevronRight size={18} /></button>
                    </div>
                    <span className="pill">{activeLeaves.length} départ(s)</span>
                </div>

                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>AGENT</th>
                                <th>SERVICE</th>
                                <th>TYPE</th>
                                <th>DÉPART</th>
                                <th>DURÉE</th>
                                <th>STATUT</th>
                            </tr>
                        </thead>
                        <tbody>
                            {activeLeaves.map((req) => (
                                <tr key={req.id} onClick={() => { setSelected(req); setModal('details'); }}>
                                    <td><b>{req.employee}</b></td>
                                    <td>{req.department}</td>
                                    <td>{req.type}</td>
                                    <td>{fmtDate(req.start)}</td>
                                    <td>{req.days} jours</td>
                                    <td><span className="status success">{req.status}</span></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}
