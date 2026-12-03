'use client';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function CongesCollectifsGestionnaire() {
    useDocumentTitle('Congés collectifs · Gestionnaire des congés');

    return (
        <>
            <PageTitle
                eyebrow="CALENDRIER COLLECTIF"
                title="Congés collectifs"
                subtitle="Consultez les périodes de fermeture imposées pour ajuster les décomptes individuels."
            />

            <section className="card list-card">
                <div className="section-head"><div><h2>Fermetures programmées</h2></div></div>
                <div className="history-row">
                    <span><b>Fermeture de fin d'année</b><small>24 déc. 2026 au 02 janv. 2027</small></span>
                    <Status status="Confirmé" />
                </div>
            </section>
        </>
    );
}
