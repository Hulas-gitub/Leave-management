'use client';
import { ArrowDownToLine, FileSpreadsheet } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function AnalysesRapportsDRH() {
    useDocumentTitle('Analyses & rapports · DRH');
    const { record, notify } = useLeave();

    const handleExport = (name) => {
        record(`a exporté le rapport ${name}`);
        notify(`Rapport « ${name} » téléchargé.`);
    };

    return (
        <>
            <PageTitle
                eyebrow="PILOTAGE & ÉTUDES RH"
                title="Analyses & rapports RH"
                subtitle="Générez les états périodiques, les bilans sociaux et les synthèses des départs en congé."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Rapports disponibles au téléchargement</h2></div>
                </div>
                {[
                    ['Bilan social des congés 2026', 'Synthèse annuelle des jours consommés et reliquats', 'Annuel'],
                    ['État mensuel des départs par direction', 'Suivi de la continuité et des absences par service', 'Mensuel'],
                    ['Consommation des permissions exceptionnelles', 'Suivi des événements familiaux et congés maternité', 'Trimestriel'],
                ].map(([title, desc, freq]) => (
                    <div className="history-row" key={title}>
                        <span><b>{title}</b><small>{desc}</small></span>
                        <div style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
                            <span className="pill">{freq}</span>
                            <button className="button button-quiet button-small" onClick={() => handleExport(title)}>
                                <ArrowDownToLine size={14} /> Exporter
                            </button>
                        </div>
                    </div>
                ))}
            </section>
        </>
    );
}
