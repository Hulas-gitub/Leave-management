'use client';
import { ArrowDownToLine, WalletCards } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function PreparationPaieGestionnaire() {
    useDocumentTitle('Préparation paie · Gestionnaire des congés');
    const { requests, notify, record } = useLeave();
    const approved = requests.filter((r) => r.status === 'Approuvée');

    return (
        <>
            <PageTitle
                eyebrow="ESPACE TRAITEMENT"
                title="Préparation du lot de paie"
                subtitle="Rapprochez les demandes approuvées avec les décomptes prévisionnels de paie."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Dossiers à intégrer au lot</h2>
                        <p>{approved.length} demande(s) approuvée(s)</p>
                    </div>
                    <button className="button button-quiet button-small" onClick={() => { record('a extrait le lot'); notify('Extraction prête.'); }}>
                        <ArrowDownToLine size={14} /> Extraire
                    </button>
                </div>
                {approved.map((r) => (
                    <div className="history-row" key={r.id}>
                        <span><b>{r.employee}</b><small>{r.id} · {r.days} j</small></span>
                        <Status status={r.status} />
                    </div>
                ))}
            </section>
        </>
    );
}
