'use client';
import { useMemo } from 'react';
import { CalendarDays, ChevronLeft, ChevronRight, Plus } from 'lucide-react';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate, holidayRegister } from '@/utils/navigationData';

export default function CalendrierAbsencesDRH() {
    useDocumentTitle('Calendrier des absences · DRH');
    const { requests, month, year, setMonth, setYear, setSelected, setModal, customHolidays } = useLeave();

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
                eyebrow="PLANNING DES ABSENCES"
                title="Calendrier des congés"
                subtitle="Consultez les départs par mois, les périodes de chevauchement et les jours fériés."
                action={
                    <button className="button button-primary" onClick={() => setModal('holiday')}>
                        <Plus size={16} /> Ajouter un jour férié
                    </button>
                }
            />

            <section className="card list-card">
                <div className="list-controls">
                    <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
                        <button className="icon-button" onClick={prevMonth} aria-label="Mois précédent"><ChevronLeft size={18} /></button>
                        <h2 style={{ textTransform: 'capitalize', margin: 0 }}>{monthName}</h2>
                        <button className="icon-button" onClick={nextMonth} aria-label="Mois suivant"><ChevronRight size={18} /></button>
                    </div>
                    <span className="pill">{activeLeaves.length} départ{activeLeaves.length > 1 ? 's' : ''} ce mois</span>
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
                    {activeLeaves.length === 0 && (
                        <div className="empty-state">
                            <CalendarDays size={24} />
                            <b>Aucun départ planifié ce mois</b>
                            <span>Les congés acceptés apparaîtront dans cette vue.</span>
                        </div>
                    )}
                </div>
            </section>
        </>
    );
}
