'use client';
import { Check } from 'lucide-react';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function PlanPluriannuelGestionnaire() {
    useDocumentTitle('Plan pluriannuel · Gestionnaire des congés');
    const { planningNotes, setPlanningNotes, record, notify } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="ESPACE TRAITEMENT"
                title="Plan pluriannuel des congés"
                subtitle="Consultez les projections de congés pour anticiper les périodes de forte sollicitation."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Notes de planification</h2></div>
                </div>
                <textarea
                    rows={4}
                    value={planningNotes}
                    onChange={(e) => setPlanningNotes(e.target.value)}
                    placeholder="Observations de service…"
                />
                <div className="modal-actions" style={{ marginTop: 8 }}>
                    <button className="button button-primary" onClick={() => { record('a noté le plan'); notify('Enregistré.'); }}>
                        <Check size={16} /> Sauvegarder
                    </button>
                </div>
            </section>
        </>
    );
}
