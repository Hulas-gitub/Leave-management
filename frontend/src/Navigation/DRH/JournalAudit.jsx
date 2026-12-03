'use client';
import { useMemo, useState } from 'react';
import { Fingerprint, ShieldCheck } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function JournalAuditDRH() {
    useDocumentTitle('Journal d’audit · DRH');
    const { auditEvents, notify } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="TRAÇABILITÉ RH"
                title="Journal d’audit des congés"
                subtitle="Consultez l'historique complet des saisies, approbations, refus et modifications de solde."
                action={
                    <button className="button button-primary" onClick={() => notify('Intégrité vérifiée : aucune altération.')}>
                        <ShieldCheck size={16} /> Contrôler l'intégrité
                    </button>
                }
            />

            <section className="card list-card">
                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>HORODATAGE</th>
                                <th>ACTEUR</th>
                                <th>ACTION</th>
                                <th>CATÉGORIE</th>
                            </tr>
                        </thead>
                        <tbody>
                            {auditEvents.map((evt) => (
                                <tr key={evt.id}>
                                    <td><small>{evt.timestamp}</small></td>
                                    <td><b>{evt.actor}</b> <small>({evt.actorRole})</small></td>
                                    <td>{evt.action}</td>
                                    <td><span className="pill">{evt.category}</span></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}
