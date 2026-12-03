'use client';
import { useState } from 'react';
import { Check, Pencil, Plus, ShieldCheck, Trash2 } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

const defaultPolicies = [
    { id: 'password', title: 'Politique de mot de passe', value: '12 caractères minimum', enabled: true },
    { id: 'lockout', title: 'Verrouillage du compte', value: 'Après 5 tentatives échouées', enabled: true },
    { id: 'mfa', title: 'Double authentification', value: 'Obligatoire pour DRH, Paie et Administrateur', enabled: true },
    { id: 'session', title: 'Expiration de session', value: '30 minutes d’inactivité', enabled: true },
];

export default function ParametresAdmin() {
    useDocumentTitle('Politique de sécurité · Administration');
    const { notify, record, confirmAction } = useLeave();
    const [policies, setPolicies] = useState(defaultPolicies);
    const [draft, setDraft] = useState({ title: '', value: '' });
    const [editingId, setEditingId] = useState(null);

    const savePolicy = () => {
        const title = draft.title.trim();
        const value = draft.value.trim();
        if (!title || !value) {
            notify('Renseignez le nom et la règle de sécurité.', 'error');
            return;
        }
        if (editingId) {
            setPolicies((items) => items.map((item) => item.id === editingId ? { ...item, title, value } : item));
            record(`a modifié la politique « ${title} »`, { operation: 'update', target: title });
        } else {
            setPolicies((items) => [...items, { id: crypto.randomUUID(), title, value, enabled: true }]);
            record(`a ajouté la politique « ${title} »`, { operation: 'create', target: title });
        }
        setDraft({ title: '', value: '' });
        setEditingId(null);
        notify('Politique de sécurité enregistrée et journalisée.');
    };

    const editPolicy = (policy) => {
        setEditingId(policy.id);
        setDraft({ title: policy.title, value: policy.value });
    };

    const deletePolicy = async (policy) => {
        const ok = await confirmAction({
            message: `Êtes-vous sûr de vouloir supprimer la politique « ${policy.title} » ?`,
            confirmLabel: 'Supprimer',
            tone: 'danger',
        });
        if (!ok) return;
        setPolicies((items) => items.filter((item) => item.id !== policy.id));
        record(`a supprimé la politique « ${policy.title} »`, { operation: 'delete', target: policy.title });
        notify('Politique supprimée et opération journalisée.');
    };

    const togglePolicy = async (policy) => {
        const ok = await confirmAction({
            message: `Êtes-vous sûr de vouloir ${policy.enabled ? 'désactiver' : 'activer'} la politique « ${policy.title} » ?`,
            confirmLabel: policy.enabled ? 'Désactiver' : 'Activer',
            tone: 'warning',
        });
        if (!ok) return;
        setPolicies((items) => items.map((item) => item.id === policy.id ? { ...item, enabled: !item.enabled } : item));
        record(`a ${policy.enabled ? 'désactivé' : 'activé'} la politique « ${policy.title} »`, { operation: 'update', target: policy.title });
        notify('État de la politique mis à jour.');
    };

    return (
        <>
            <PageTitle
                eyebrow="ADMINISTRATION · CONTRÔLES D’ACCÈS"
                title="Politique de sécurité"
                subtitle="Définissez, activez et révisez les règles de protection appliquées aux comptes LEAV."
            />

            <div className="system-banner">
                <span><ShieldCheck size={19} /></span>
                <div>
                    <b>Configuration sécurisée</b>
                    <small>Chaque création, modification ou suppression est ajoutée au journal d’audit.</small>
                </div>
                <Status status="Opérationnel" />
            </div>

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Règles de sécurité</h2>
                        <p>{policies.length} politique{policies.length === 1 ? '' : 's'} configurée{policies.length === 1 ? '' : 's'}</p>
                    </div>
                    <span className="status success"><i /> Contrôles administrables</span>
                </div>

                <div className="policy-list">
                    {policies.map((policy) => (
                        <div className="policy-item" key={policy.id}>
                            <div>
                                <strong>{policy.title}</strong>
                                <small>{policy.value}</small>
                            </div>
                            <button
                                className={`switch ${policy.enabled ? 'on' : ''}`}
                                type="button"
                                aria-label={`${policy.enabled ? 'Désactiver' : 'Activer'} ${policy.title}`}
                                aria-pressed={policy.enabled}
                                onClick={() => togglePolicy(policy)}
                            >
                                <i />
                            </button>
                            <div className="policy-actions">
                                <button
                                    className="button button-quiet button-small"
                                    type="button"
                                    aria-label={`Modifier ${policy.title}`}
                                    onClick={() => editPolicy(policy)}
                                >
                                    <Pencil size={14} />
                                </button>
                                <button
                                    className="button button-quiet button-small"
                                    type="button"
                                    aria-label={`Supprimer ${policy.title}`}
                                    onClick={() => deletePolicy(policy)}
                                >
                                    <Trash2 size={14} />
                                </button>
                            </div>
                        </div>
                    ))}
                </div>

                <div className="policy-form">
                    <label htmlFor="policy-title">
                        Nom de la règle
                        <input
                            id="policy-title"
                            value={draft.title}
                            onChange={(e) => setDraft((c) => ({ ...c, title: e.target.value }))}
                            placeholder="Ex. Durée de session"
                        />
                    </label>
                    <label htmlFor="policy-value">
                        Paramètre / valeur
                        <input
                            id="policy-value"
                            value={draft.value}
                            onChange={(e) => setDraft((c) => ({ ...c, value: e.target.value }))}
                            placeholder="Ex. 20 minutes d’inactivité"
                        />
                    </label>
                    <div className="policy-actions">
                        <button className="button button-primary button-small" type="button" onClick={savePolicy}>
                            {editingId ? <Check size={15} /> : <Plus size={15} />} {editingId ? 'Enregistrer' : 'Ajouter une règle'}
                        </button>
                        {editingId && (
                            <button className="button button-quiet button-small" type="button" onClick={() => { setEditingId(null); setDraft({ title: '', value: '' }); }}>
                                Annuler
                            </button>
                        )}
                    </div>
                </div>
            </section>
        </>
    );
}
