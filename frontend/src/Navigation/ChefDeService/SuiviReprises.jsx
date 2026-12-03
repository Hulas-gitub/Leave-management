'use client';
import { useState } from 'react';
import { Check } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const returnSeed = [
    { name: 'Jean Mba', end: '26 nov. 2026', reprise: '27 nov. 2026', status: 'À confirmer' },
    { name: 'Sylvie Obame', end: '24 nov. 2026', reprise: '25 nov. 2026', status: 'En retard' },
];

export default function SuiviReprisesChef() {
    useDocumentTitle('Suivi des reprises · Chef de service');
    const { notify, record } = useLeave();
    const [returns, setReturns] = useState(returnSeed);

    const markReturned = (name) => {
        setReturns((cur) => cur.map((item) => item.name === name ? { ...item, status: 'Reprise confirmée' } : item));
        record(`a confirmé le retour au poste de ${name}`);
        notify(`Reprise confirmée pour ${name}.`);
    };

    return (
        <>
            <PageTitle
                eyebrow="SERVICE"
                title="Suivi des reprises de l'équipe"
                subtitle="Signalez les retours effectifs de vos collaborateurs à leur poste de travail."
            />

            <section className="card list-card">
                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th>COLLABORATEUR</th>
                                <th>REPRISE PRÉVUE</th>
                                <th>ÉTAT</th>
                                <th>GESTION</th>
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
                                                <Check size={14} /> Confirmer présence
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
