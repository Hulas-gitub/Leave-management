'use client';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function ChargePrevisionnelleDG() {
    useDocumentTitle('Charge prévisionnelle · Direction Générale');

    return (
        <>
            <PageTitle
                eyebrow="PILOTAGE GLOBAL"
                title="Charge prévisionnelle des absences"
                subtitle="Vision macroscopique de l'impact des absences sur les capacités de l'entreprise."
            />

            <section className="card list-card">
                <div className="section-head"><div><h2>Indicateurs stratégiques</h2></div><Status status="Sain" /></div>
                <div className="setting-row"><span>Taux d'absentéisme global prévisionnel</span><b>4,8 %</b></div>
                <div className="setting-row"><span>Impact sur la productivité</span><b>Faible (anticipé)</b></div>
            </section>
        </>
    );
}
