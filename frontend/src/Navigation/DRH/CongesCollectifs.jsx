'use client';
import { Users } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function CongesCollectifsDRH() {
    useDocumentTitle('Congés collectifs · DRH');

    return (
        <>
            <PageTitle
                eyebrow="PLANIFICATION D’ENTREPRISE"
                title="Congés collectifs & fermetures"
                subtitle="Définissez les périodes de fermeture annuelle collective et appliquez-les aux compteurs."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Périodes collectives 2026–2027</h2></div>
                </div>
                {[
                    ['Direction technique · Fin d’année', '24 déc. 2026 — 02 janv. 2027 · 6 jours ouvrables', 'À valider DRH'],
                    ['Agence Centre · Trêve estivale', '03 août 2026 — 14 août 2026 · 10 jours ouvrables', 'Approuvé'],
                ].map(([title, desc, st]) => (
                    <div className="history-row" key={title}>
                        <span><b>{title}</b><small>{desc}</small></span>
                        <Status status={st} />
                    </div>
                ))}
            </section>
        </>
    );
}
