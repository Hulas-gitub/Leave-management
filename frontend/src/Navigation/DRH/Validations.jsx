'use client';
import { Check, CheckCheck, Clock3, FileCheck2, FileClock } from 'lucide-react';
import { PageTitle, StatCard, Status, WorkflowTrack } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { fmtDate, agentsSeed } from '@/utils/navigationData';

export default function ValidationsDRH() {
    useDocumentTitle('Validations · DRH');
    const { requests, setSelected, setModal, approveRequest, setRejectReason } = useLeave();
    const filtered = requests.filter((r) => r.status === 'En attente DRH');

    return (
        <>
            <PageTitle
                eyebrow="FILE DE VALIDATION DRH"
                title="Approbations finales"
                subtitle="Contrôlez les droits acquis, les pièces justificatives et donnez le visa final avant paie."
            />

            <div className="workflow-banner">
                <div className="workflow-icon"><FileCheck2 size={18} /></div>
                <div>
                    <b>Circuit de traitement en 7 étapes</b>
                    <span>Réception → Contrôle des droits → Validation niveau 1 → Approbation DRH → Notification → Départ → Reprise & classement</span>
                </div>
                <span className="workflow-step">ÉTAPE 4 / 7</span>
            </div>

            <div className="stats-grid validation-stats">
                <StatCard label="Dans votre file" value={String(filtered.length).padStart(2, '0')} note="Décision attendue" icon={<FileClock size={18} />} tone="amber" />
                <StatCard label="Délai moyen" value="1,8 j" note="Sur les 30 derniers jours" icon={<Clock3 size={18} />} tone="lavender" />
                <StatCard label="Décisions ce mois" value="42" note="Tous services confondus" icon={<CheckCheck size={18} />} tone="green" />
            </div>

            <section className="card validation-list">
                <div className="section-head">
                    <div>
                        <h2>Demandes en attente DRH</h2>
                        <p>{filtered.length} dossier{filtered.length === 1 ? '' : 's'} requiert votre signature</p>
                    </div>
                </div>

                {filtered.length === 0 ? (
                    <div className="empty-state">
                        <CheckCheck size={24} />
                        <b>Votre file est à jour</b>
                        <span>Aucun dossier n'est en attente d'approbation DRH.</span>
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
                                    <Check size={15} /> Valider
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
