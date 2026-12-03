'use client';
import { useState } from 'react';
import { LogOut, Plus, ShieldCheck } from 'lucide-react';
import { PageTitle, Status, Modal } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function SortieAgentDRH() {
    useDocumentTitle('Sortie de l’agent · DRH');
    const { record, notify } = useLeave();
    const [open, setOpen] = useState(false);
    const [records, setRecords] = useState([
        { name: 'Alice Ondo', date: '31 déc. 2026', reason: 'Retraite', status: 'À viser DRH' },
    ]);
    const [name, setName] = useState('');
    const [reason, setReason] = useState('Démission');

    const handleCreate = (e) => {
        e.preventDefault();
        if (name.trim().length < 3) return;
        setRecords([...records, { name: name.trim(), date: 'Prochainement', reason, status: 'À viser DRH' }]);
        setOpen(false);
        setName('');
        record(`a préparé un dossier de sortie pour ${name}`);
        notify(`Dossier de sortie initié pour ${name}.`);
    };

    return (
        <>
            <PageTitle
                eyebrow="CYCLE DE VIE RH"
                title="Départ & sortie d’agent"
                subtitle="Préparez le solde de tout compte en jours de congé non consommés."
                action={
                    <button className="button button-primary" onClick={() => setOpen(true)}>
                        <Plus size={16} /> Initier un dossier de sortie
                    </button>
                }
            />

            <section className="card list-card">
                <div className="section-head">
                    <div><h2>Dossiers de départ en cours</h2></div>
                </div>
                {records.map((r) => (
                    <div className="history-row" key={r.name}>
                        <span><b>{r.name}</b><small>{r.reason} · départ prévu le {r.date}</small></span>
                        <Status status={r.status} />
                    </div>
                ))}
            </section>

            {open && (
                <Modal title="Préparer une sortie d'agent" onClose={() => setOpen(false)}>
                    <form className="form-stack" onSubmit={handleCreate}>
                        <label>Nom complet de l'agent</label>
                        <input value={name} onChange={(e) => setName(e.target.value)} placeholder="Ex. Paul Nguema" required />
                        <label>Motif de la sortie</label>
                        <select value={reason} onChange={(e) => setReason(e.target.value)}>
                            <option>Démission</option>
                            <option>Retraite</option>
                            <option>Fin de contrat</option>
                            <option>Autre</option>
                        </select>
                        <div className="modal-actions">
                            <button className="button button-quiet" type="button" onClick={() => setOpen(false)}>Annuler</button>
                            <button className="button button-primary" type="submit">Enregistrer</button>
                        </div>
                    </form>
                </Modal>
            )}
        </>
    );
}
