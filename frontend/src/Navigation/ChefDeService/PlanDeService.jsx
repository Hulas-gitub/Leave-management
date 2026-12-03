'use client';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function PlanDeServiceChef() {
    useDocumentTitle('Plan de service · Chef de service');

    return (
        <>
            <PageTitle
                eyebrow="PILOTAGE SERVICE"
                title="Plan de service"
                subtitle="Assurez le maintien des compétences critiques et l'effectif minimal requis."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Continuité opérationnelle</h2></div>
                    <Status status="Conforme" />
                </div>
                <div className="setting-row"><span>Seuil d'effectif minimal respecté</span><b>Oui (85 %)</b></div>
                <div className="setting-row"><span>Remplacements prévus</span><b>100 % couverts</b></div>
            </section>
        </>
    );
}
