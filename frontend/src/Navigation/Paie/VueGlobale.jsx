'use client';
import { useNavigate } from 'react-router-dom';
import { ArrowRight, CheckCheck, FileClock, FileSpreadsheet, WalletCards } from 'lucide-react';
import { PageTitle, StatCard } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function VueGlobalePaie() {
    useDocumentTitle('Espace Paie · Paie');
    const navigate = useNavigate();

    return (
        <>
            <PageTitle
                eyebrow="ESPACE TRAITEMENT DE LA PAIE"
                title="Tableau de bord de la paie"
                subtitle="Consultez les lots de congés validés, téléchargez les packs mensuels et confirmez les prises en compte."
            />

            <div className="payroll-callout">
                <div className="payroll-callout-icon"><WalletCards size={21} /></div>
                <div>
                    <b>Le lot de décembre est validé et verrouillé</b>
                    <span>DRH · pack du mois sans pièce médicale</span>
                </div>
                <button className="button button-primary button-small" onClick={() => navigate('/Navigation/Paie/LotsDuMois')}>
                    Ouvrir le lot <ArrowRight size={15} />
                </button>
            </div>

            <div className="stats-grid">
                <StatCard label="Lots prêts" value="01" note="Décembre 2026" icon={<FileSpreadsheet size={18} />} tone="green" />
                <StatCard label="À traiter" value="04" note="Demandes validées dans le lot" icon={<FileClock size={18} />} tone="amber" />
                <StatCard label="Erreurs à signaler" value="00" note="Aucun écart en attente" icon={<CheckCheck size={18} />} tone="lavender" />
                <StatCard label="Dernier lot traité" value="Nov." note="Traité le 04 novembre" icon={<WalletCards size={18} />} tone="rose" />
            </div>

            <section className="card">
                <div className="section-head">
                    <div>
                        <span className="card-kicker">VOTRE PÉRIMÈTRE</span>
                        <h2>Un pack mensuel, zéro ressaisie</h2>
                        <p>Téléchargez les lignes validées, puis marquez le lot traité.</p>
                    </div>
                </div>
                <div className="payroll-flow">
                    <span><i>1</i><b>Ouvrir le lot</b><small>Documents contrôlés</small></span>
                    <ArrowRight size={17} />
                    <span><i>2</i><b>Télécharger le pack</b><small>Tableau mensuel + décisions</small></span>
                    <ArrowRight size={17} />
                    <span><i>3</i><b>Marquer traité</b><small>Confirmer la prise en compte</small></span>
                </div>
            </section>

            <button className="text-button" onClick={() => navigate('/Navigation/Paie/ChargePrevisionnelle')}>
                Consulter la charge prévisionnelle <ArrowRight size={15} />
            </button>
        </>
    );
}
