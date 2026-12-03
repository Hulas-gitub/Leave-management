'use client';
import { Check, CheckCheck, Clock3, FileCheck2, FileClock } from 'lucide-react';
import { PageTitle, StatCard, Status, WorkflowTrack } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate, agentsSeed } from '@/utils/navigationData';

export default function ValidationsChef() {
    useDocumentTitle('Validations · Chef de service');
    const { requests, setSelected, setModal, approveRequest, setRejectReason } = useLeave();
    const filtered = requests.filter((r) => r.status.includes('niveau 1'));

    return (
        <>
            <PageTitle
                eyebrow="FILE DE VALIDATION SERVICE"
                title="Visas niveau 1"
                subtitle="Contrôlez la continuité de service et apposez votre visa préalable avant transmission DRH."
            />

            <div className="workflow-banner">
                <div className="workflow-icon"><FileCheck2 size={18} /></div>
                <div>
                    <b>Circuit de traitement en 7 étapes</b>
                    <span>Réception → Contrôle des droits → Validation niveau 1 → Approbation DRH → Notification → Départ → Reprise & classement</span>
                </div>
                <span className="workflow-step">ÉTAPE 3 / 7</span>
            </div>

            <div className="stats-grid validation-stats">
                <StatCard label="Dans votre file" value={String(filtered.length).padStart(2, '0')} note="Visa niveau 1 requis" icon={<FileClock size={18} />} tone="amber" />
                <StatCard label="Délai moyen" value="1,2 j" note="Sur votre service" icon={<Clock3 size={18} />} tone="lavender" />
                <StatCard label="Validations" value="18" note="Ce trimestre" icon={<CheckCheck size={18} />} tone="green" />
            </div>

            <section className="card validation-list">
                <div className="section-head">
                    <div>
                        <h2>Demandes en attente de visa</h2>
                        <p>{filtered.length} demande{filtered.length === 1 ? '' : 's'} de votre service</p>
                    </div>
                </div>

                {filtered.length === 0 ? (
                    <div className="empty-state">
                        <CheckCheck size={24} />
                        <b>Votre file est à jour</b>
                        <span>Aucune demande en attente de visa dans votre service.</span>
                    </div>
                ) : (
                    filtered.map((request) => (
                        <article className="validation-item" key={request.id}>
                            <span className="avatar avatar-soft avatar-large">{request.initials}</span>
                            <div className="validation-main">
                                <div>
                                    <b>{request.employee}</b>
                                    <span className="reference-muted">{request.id}</span>
                                </div>
                                <p>{request.type} · {request.days} jours · départ le {fmtDate(request.start)}</p>
                                <div className="validation-meta">
                                    <span>{request.department}</span>
                                    <span>Solde estimé : {Math.max(0, (agentsSeed.find((a) => a.name === request.employee)?.balance ?? 18) - request.days)} j</span>
                                </div>
                                <WorkflowTrack step={request.step} status={request.status} />
                            </div>
                            <div className="validation-actions">
                                <Status status={request.status} />
                                <button className="button button-quiet button-small" onClick={() => { setSelected(request); setModal('details'); }}>
                                    Consulter
                                </button>
                                <button className="button button-primary button-small" onClick={() => approveRequest(request)}>
                                    <Check size={15} /> Viser
                                </button>
                                <button className="button button-danger-quiet button-small" onClick={() => { setSelected(request); setRejectReason(''); setModal('reject'); }}>
                                    Refuser
                                </button>
                            </div>
                        </article>
                    ))
                )}
            </section>
        </>
    );
}
