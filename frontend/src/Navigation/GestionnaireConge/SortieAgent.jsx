'use client';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function SortieAgentGestionnaire() {
    useDocumentTitle('Sortie de l’agent · Gestionnaire des congés');

    return (
        <>
            <PageTitle
                eyebrow="CYCLE DE VIE"
                title="Dossiers de sortie d’agent"
                subtitle="Consultez les dossiers de départ et préparez les attestations de solde de congé."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Suivi des départs</h2></div>
                    <span className="status neutral">1 dossier</span>
                </div>
                <div className="history-row">
                    <span><b>Alice Ondo</b><small>Départ prévu le 31 déc. 2026 · Solde restant : 18 jours</small></span>
                    <Status status="En cours de calcul" />
                </div>
            </section>
        </>
    );
}
