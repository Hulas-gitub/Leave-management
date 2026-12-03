'use client';
import { ArrowDownToLine, Check, CheckCheck, WalletCards } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function DocumentsPaieDRH() {
    useDocumentTitle('Documents & paie · DRH');
    const { requests, record, notify } = useLeave();
    const approved = requests.filter((r) => r.status === 'Approuvée');

    const handleDownload = () => {
        record('a téléchargé le pack de paie mensuel');
        notify('Pack de paie téléchargé (sans pièces médicales).');
    };

    return (
        <>
            <PageTitle
                eyebrow="TRANSMISSION PAIE · DRH"
                title="Documents & lots de paie"
                subtitle="Validez et transmettez le pack mensuel des congés approuvés au service Paie."
                action={
                    <button className="button button-primary" onClick={handleDownload}>
                        <ArrowDownToLine size={16} /> Télécharger le pack paie
                    </button>
                }
            />

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Lot du mois · Décembre 2026</h2>
                        <p>{approved.length} dossier(s) validé(s) prêts pour transmission</p>
                    </div>
                    <Status status="Lot validé et verrouillé" />
                </div>
                {approved.map((r) => (
                    <div className="history-row" key={r.id}>
                        <span><b>{r.employee}</b><small>{r.id} · {r.days} jours · {r.type}</small></span>
                        <Status status="Approuvée" />
                    </div>
                ))}
            </section>
        </>
    );
}
