'use client';
import { useState } from 'react';
import { CheckCheck, ShieldCheck } from 'lucide-react';
import { PageTitle, StatCard, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function ClotureAnnuelleDRH() {
    useDocumentTitle('Clôture annuelle · DRH');
    const [closed, setClosed] = useState(false);

    return (
        <>
            <PageTitle
                eyebrow="CYCLE ANNUEL · P09"
                title="Clôture annuelle de l’exercice"
                subtitle="Calculez les reliquats, appliquez les plafonds de report et initialisez les nouveaux droits."
                action={
                    <button className="button button-primary" onClick={() => setClosed(true)}>
                        <CheckCheck size={16} /> Lancer la clôture 2026
                    </button>
                }
            />

            <div className="stats-grid">
                <StatCard label="Exercice en cours" value="2026" note="En préparation de clôture" icon={<CheckCheck size={18} />} tone="green" />
                <StatCard label="Plafond de report" value="10 j" note="Maximum légal de jours reportables" icon={<ShieldCheck size={18} />} tone="lavender" />
            </div>

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Contrôles préalables à la clôture</h2>
                        <p>Vérifiez ces étapes avant de verrouiller les soldes de l'année</p>
                    </div>
                    <Status status={closed ? 'Clôture effectuée' : 'En attente'} />
                </div>
                <div className="setting-row"><span>Toutes les demandes de 2026 sont statuées</span><Status status="Vérifié" /></div>
                <div className="setting-row"><span>Reprises de travail confirmées</span><Status status="Conforme" /></div>
                <div className="setting-row"><span>Transmission des lots à la paie achevée</span><Status status="Validé" /></div>
            </section>
        </>
    );
}
