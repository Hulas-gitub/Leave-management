'use client';
import { ArrowRight, CircleHelp, ShieldCheck } from 'lucide-react';
import { PageTitle } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';
import { navByRole, operationsNavByRole, rolePageRoutes } from '@/utils/navigationData';
import { useNavigate } from 'react-router-dom';

const descriptions = {
    overview: 'Indicateurs, demandes en cours et raccourcis vers les actions du quotidien.',
    requests: 'Consulter les dossiers, suivre leur statut et accéder aux détails.',
    validation: 'Traiter les demandes selon votre niveau de validation et votre périmètre.',
    agents: 'Consulter les fiches du personnel et les soldes de congés.',
    import: 'Préparer et contrôler la reprise des données avant import.',
    calendar: 'Visualiser les absences et les jours fériés sur le calendrier.',
    holidays: 'Consulter les jours fériés et, selon vos droits, ajouter un jour décrété.',
    planning: 'Suivre les départs, la continuité de service et les hypothèses de projection.',
    payroll: 'Préparer ou consulter les lots de paie selon votre rôle.',
    reports: 'Consulter les rapports et les indicateurs accessibles à votre profil.',
    audit: 'Vérifier la traçabilité des actions et des événements.',
    settings: 'Gérer les paramètres techniques accessibles à l’administration.',
    users: 'Consulter et administrer les accès et rôles utilisateurs.',
    documents: 'Consulter les dossiers numérisés associés aux demandes.',
    close: 'Préparer la clôture et la reprise annuelle des soldes.',
    returns: 'Confirmer les retours après congé et signaler les retards.',
    exits: 'Préparer la sortie et le solde de tout compte en jours.',
    collective: 'Planifier les congés collectifs et contrôler les exceptions.'
};

export default function Guide() {
    useDocumentTitle('Guide LEAV · Aide');
    const { currentRole } = useLeave();
    const navigate = useNavigate();

    const allNav = [
        ...(navByRole[currentRole] ?? []),
        ...(operationsNavByRole[currentRole] ?? []),
    ];

    const handleNavigate = (pageId) => {
        const path = rolePageRoutes[currentRole]?.[pageId];
        if (path) navigate(path);
    };

    return (
        <>
            <PageTitle
                eyebrow="CENTRE D’AIDE · LEAV"
                title="Guide des écrans"
                subtitle={`Retrouvez les écrans disponibles pour le profil ${currentRole}. Sélectionnez un écran pour y accéder.`}
            />

            <div className="help-guide-summary">
                <span className="help-guide-icon"><CircleHelp size={19} /></span>
                <div>
                    <b>Votre espace, écran par écran</b>
                    <p>La liste ci-dessous correspond à vos droits actuels. Les écrans non accessibles à votre rôle n’y figurent pas.</p>
                </div>
                <span className="help-screen-count">{allNav.reduce((total, group) => total + group.items.length, 0)} écrans</span>
            </div>

            <div className="help-screen-groups">
                {allNav.map((group) => (
                    <section className="card help-screen-group" key={group.section}>
                        <div className="help-group-title">
                            <span>{group.section}</span>
                            <small>{group.items.length} écran{group.items.length > 1 ? 's' : ''}</small>
                        </div>
                        <div className="help-screen-list">
                            {group.items.map((item) => {
                                const Icon = item.icon;
                                return (
                                    <button
                                        type="button"
                                        className="help-screen-link"
                                        key={item.id}
                                        onClick={() => handleNavigate(item.id)}
                                    >
                                        <span className="help-screen-icon"><Icon size={17} /></span>
                                        <span>
                                            <b>{item.label}</b>
                                            <small>{descriptions[item.id] ?? 'Accéder aux informations et actions disponibles pour cet écran.'}</small>
                                        </span>
                                        <ArrowRight size={16} />
                                    </button>
                                );
                            })}
                        </div>
                    </section>
                ))}
            </div>

            <div className="notice notice-info help-guide-note">
                <ShieldCheck size={17} />
                <span>Les actions disponibles varient selon votre rôle.</span>
            </div>
        </>
    );
}
