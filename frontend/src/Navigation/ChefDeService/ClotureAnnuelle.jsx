'use client';
import { PageTitle, StatCard, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function ClotureAnnuelleChef() {
    useDocumentTitle('Clôture annuelle · Chef de service');

    return (
        <>
            <PageTitle
                eyebrow="SIMULATION DE CLÔTURE"
                title="Clôture annuelle · Vue service"
                subtitle="Consultez les simulations de report des congés non consommés de votre équipe."
            />

            <div className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Simulation des reliquats de l'équipe</h2>
                        <p>Exercice 2026 vers 2027</p>
                    </div>
                    <span className="status neutral">Consultation</span>
                </div>
                <div className="setting-row"><span>Plafond de report autorisé</span><b>10 jours max</b></div>
                <div className="setting-row"><span>Agents concernés par un écrêtement</span><b>0 agent</b></div>
            </div>
        </>
    );
}
