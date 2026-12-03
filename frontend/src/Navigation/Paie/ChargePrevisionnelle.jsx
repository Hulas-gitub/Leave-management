'use client';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function ChargePrevisionnellePaie() {
    useDocumentTitle('Charge prévisionnelle · Paie');

    return (
        <>
            <PageTitle
                eyebrow="PAIE & IMPACTS"
                title="Charge prévisionnelle"
                subtitle="Anticipez les volumes d'indemnités de congé et les congés exceptionnels à venir."
            />

            <section className="card list-card">
                <div className="section-head"><div><h2>Volumes prévus</h2></div></div>
                <div className="setting-row"><span>Décembre 2026 : 4 dossiers validés</span><Status status="Prêt pour calcul" /></div>
                <div className="setting-row"><span>Janvier 2027 : 12 dossiers estimés</span><Status status="Prévision" /></div>
            </section>
        </>
    );
}
