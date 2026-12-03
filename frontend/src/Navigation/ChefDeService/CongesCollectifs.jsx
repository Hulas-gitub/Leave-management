'use client';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function CongesCollectifsChef() {
    useDocumentTitle('Congés collectifs · Chef de service');

    return (
        <>
            <PageTitle
                eyebrow="SERVICE"
                title="Congés collectifs du service"
                subtitle="Consultez l'impact des fermetures collectives sur les plannings de votre équipe."
            />

            <section className="card list-card">
                <div className="section-head"><div><h2>Fermeture d'équipe</h2></div></div>
                <div className="history-row">
                    <span><b>Période de fin d'année</b><small>Décompte automatique de 6 jours sur les soldes</small></span>
                    <Status status="Validé" />
                </div>
            </section>
        </>
    );
}
