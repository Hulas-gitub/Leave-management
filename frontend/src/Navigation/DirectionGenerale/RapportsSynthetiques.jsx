'use client';
import { ArrowDownToLine, FileSpreadsheet } from 'lucide-react';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function RapportsSynthetiquesDG() {
    useDocumentTitle('Rapports synthétiques · Direction Générale');
    const { record, notify } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="SYNTHÈSES EXÉCUTIVES"
                title="Rapports synthétiques"
                subtitle="Téléchargez les tableaux de bord consolidés pour le comité de direction."
            />

            <section className="card list-card">
                <div className="section-head"><div><h2>Synthèses de direction</h2></div></div>
                <div className="history-row">
                    <span><b>Synthèse annuelle consolidée</b><small>Toutes directions confondues · KPI et ratios de continuité</small></span>
                    <button className="button button-quiet button-small" onClick={() => { record('a téléchargé la synthèse DG'); notify('Synthèse téléchargée.'); }}>
                        <ArrowDownToLine size={14} /> Télécharger
                    </button>
                </div>
            </section>
        </>
    );
}
