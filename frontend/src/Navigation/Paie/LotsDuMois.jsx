'use client';
import { ArrowDownToLine, Check, CheckCheck, WalletCards } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function LotsDuMoisPaie() {
    useDocumentTitle('Lots du mois · Paie');
    const { requests, markPayroll, record, notify } = useLeave();
    const approved = requests.filter((r) => r.status === 'Approuvée');

    return (
        <>
            <PageTitle
                eyebrow="ESPACE TRAITEMENT PAIE"
                title="Lots mensuels de congé"
                subtitle="Téléchargez les lignes validées sans donnée médicale confidentielle et marquez le lot traité."
                action={
                    <button className="button button-primary" onClick={markPayroll}>
                        <CheckCheck size={16} /> Marquer le lot traité
                    </button>
                }
            />

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Pack Décembre 2026</h2>
                        <p>{approved.length} ligne(s) validée(s) par la DRH</p>
                    </div>
                    <button className="button button-quiet button-small" onClick={() => { record('a téléchargé le pack'); notify('Téléchargé.'); }}>
                        <ArrowDownToLine size={14} /> Télécharger le tableau
                    </button>
                </div>
                {approved.map((r) => (
                    <div className="history-row" key={r.id}>
                        <span><b>{r.employee}</b><small>{r.department} · {r.days} jours ouvrables</small></span>
                        <Status status="Prêt pour paie" />
                    </div>
                ))}
            </section>
        </>
    );
}
