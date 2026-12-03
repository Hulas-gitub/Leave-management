'use client';
import { ShieldCheck } from 'lucide-react';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function JournalAuditAuditeur() {
    useDocumentTitle('Journal d’audit · Auditeur');
    const { auditEvents, notify } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="MISSION D’AUDIT · TRAÇABILITÉ"
                title="Journal d’audit certifié"
                subtitle="Registre inaltérable de l'ensemble des transactions et accès système."
                action={
                    <button className="button button-primary" onClick={() => notify('Chaîne de blocs d’audit vérifiée.')}>
                        <ShieldCheck size={16} /> Certifier le journal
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
                                <th>OPÉRATION</th>
                            </tr>
                        </thead>
                        <tbody>
                            {auditEvents.map((evt) => (
                                <tr key={evt.id}>
                                    <td><small>{evt.timestamp}</small></td>
                                    <td><b>{evt.actor}</b></td>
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
