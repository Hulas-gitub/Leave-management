'use client';
import { ArrowDownToLine, FileSpreadsheet } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function RapprochementsPaie() {
    useDocumentTitle('Rapprochements · Paie');
    const { record, notify } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="CONTRÔLE PAIE"
                title="Rapprochements des congés"
                subtitle="Contrôlez la concordance entre les congés posés et les bulletins de paie édités."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Rapports de rapprochement</h2></div>
                </div>
                <div className="history-row">
                    <span><b>Rapprochement mensuel des absences</b><small>Comparaison des jours validés vs décomptes paie</small></span>
                    <button className="button button-quiet button-small" onClick={() => { record('a exporté le rapprochement'); notify('Exporté.'); }}>
                        <ArrowDownToLine size={14} /> Télécharger CSV
                    </button>
                </div>
            </section>
        </>
    );
}
