'use client';
import { Activity, Check } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function PlanPluriannuelDRH() {
    useDocumentTitle('Plan pluriannuel · DRH');
    const { planningNotes, setPlanningNotes, record, notify } = useLeave();

    const handleSave = () => {
        record('a mis à jour le plan pluriannuel');
        notify('Plan pluriannuel enregistré.');
    };

    return (
        <>
            <PageTitle
                eyebrow="ANTICIPATION & PROJECTIONS"
                title="Plan pluriannuel des départs"
                subtitle="Anticipez la charge des absences sur 2026–2028 et préservez la continuité des activités."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Prévisions pluriannuelles</h2>
                        <p>Arbitrages prévisionnels par direction</p>
                    </div>
                    <span className="status success"><i /> Actif</span>
                </div>
                <div className="setting-row"><span>Projection 2026 : 8 426 jours planifiés</span><Status status="Confirmé" /></div>
                <div className="setting-row"><span>Projection 2027 : 8 750 jours estimés</span><Status status="Provisoire" /></div>
                <div className="setting-row"><span>Projection 2028 : 9 100 jours estimés</span><Status status="Hypothèse" /></div>

                <div style={{ marginTop: 20 }}>
                    <label>Observations DRH</label>
                    <textarea
                        rows={3}
                        value={planningNotes}
                        onChange={(e) => setPlanningNotes(e.target.value)}
                        placeholder="Notes sur les pics d'absences estivaux ou de fin d'année…"
                    />
                    <div className="modal-actions" style={{ marginTop: 8 }}>
                        <button className="button button-primary" onClick={handleSave}>
                            <Check size={16} /> Enregistrer l'observation
                        </button>
                    </div>
                </div>
            </section>
        </>
    );
}
