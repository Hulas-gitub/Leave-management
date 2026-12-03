'use client';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function JournalAuditChef() {
    useDocumentTitle('Journal d’audit · Chef de service');
    const { auditEvents } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="TRAÇABILITÉ SERVICE"
                title="Journal d’audit du périmètre"
                subtitle="Historique des visas et décisions prises au sein de votre service."
            />

            <section className="card list-card">
                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>HORODATAGE</th>
                                <th>ACTEUR</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            {auditEvents.slice(0, 10).map((evt) => (
                                <tr key={evt.id}>
                                    <td><small>{evt.timestamp}</small></td>
                                    <td><b>{evt.actor}</b></td>
                                    <td>{evt.action}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}
