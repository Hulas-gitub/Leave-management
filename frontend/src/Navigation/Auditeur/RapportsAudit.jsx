'use client';
import { ArrowDownToLine, FileSpreadsheet, Fingerprint } from 'lucide-react';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function RapportsAuditAuditeur() {
    useDocumentTitle('Rapports d’audit · Auditeur');
    const { record, notify } = useLeave();

    const handleExport = (title) => {
        record(`a exporté pour audit le rapport ${title}`);
        notify(`Rapport certifié ${title} téléchargé.`);
    };

    return (
        <>
            <PageTitle
                eyebrow="AUDIT & CONTRÔLE INTERNE"
                title="Rapports certifiés"
                subtitle="Consultez et exportez les rapports périodiques d'audit avec filigrane de traçabilité."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Rapports conformes</h2></div>
                </div>
                {[
                    ['Rapport annuel de conformité légale', 'Contrôle des plafonds de report et de l’écrêtement des congés'],
                    ['Audit de séparation des tâches', 'Vérification de l’absence d’auto-approbation'],
                    ['Rapprochement des justificatifs RH', 'Contrôle des pièces pour permissions exceptionnelles'],
                ].map(([title, desc]) => (
                    <div className="history-row" key={title}>
                        <span><b>{title}</b><small>{desc}</small></span>
                        <button className="button button-quiet button-small" onClick={() => handleExport(title)}>
                            <ArrowDownToLine size={14} /> PDF Certifié
                        </button>
                    </div>
                ))}
            </section>
        </>
    );
}
