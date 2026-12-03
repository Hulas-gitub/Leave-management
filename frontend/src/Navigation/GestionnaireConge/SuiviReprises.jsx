'use client';
import { useState } from 'react';
import { Check } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const returnSeed = [
    { name: 'Jean Mba', end: '26 nov. 2026', reprise: '27 nov. 2026', service: 'Exploitation', status: 'À confirmer' },
    { name: 'Sylvie Obame', end: '24 nov. 2026', reprise: '25 nov. 2026', service: 'Commercial', status: 'En retard' },
    { name: 'Patrick Nzé', end: '30 nov. 2026', reprise: '1 déc. 2026', service: 'Technique', status: 'À venir' },
];

export default function SuiviReprisesGestionnaire() {
    useDocumentTitle('Suivi des reprises · Gestionnaire des congés');
    const { notify, record } = useLeave();
    const [returns, setReturns] = useState(returnSeed);

    const markReturned = (name) => {
        setReturns((cur) => cur.map((item) => item.name === name ? { ...item, status: 'Reprise confirmée' } : item));
        record(`a confirmé la reprise de ${name}`);
        notify(`Reprise de ${name} validée.`);
    };

    return (
        <>
            <PageTitle
                eyebrow="TRAITEMENT"
                title="Suivi des reprises de service"
                subtitle="Contrôlez les retours de congé et repérez les écarts de reprise."
            />

            <section className="card list-card">
                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>AGENT</th>
                                <th>DATE DE REPRISE</th>
                                <th>STATUT</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            {returns.map((item) => (
                                <tr key={item.name}>
                                    <td><b>{item.name}</b></td>
                                    <td>{item.reprise}</td>
                                    <td><Status status={item.status} /></td>
                                    <td>
                                        {item.status !== 'Reprise confirmée' && (
                                            <button className="button button-quiet button-small" onClick={() => markReturned(item.name)}>
                                                <Check size={14} /> Confirmer
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}
