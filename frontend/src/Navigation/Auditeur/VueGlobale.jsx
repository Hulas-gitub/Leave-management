'use client';
import { useNavigate } from 'react-router-dom';
import { Archive, ArrowRight, CalendarDays, FileSpreadsheet, Fingerprint, ShieldCheck } from 'lucide-react';
import { PageTitle, StatCard } from '@/Component/ComposantsCommuns';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function VueGlobaleAuditeur() {
    useDocumentTitle('Espace de consultation · Auditeur');
    const navigate = useNavigate();

    return (
        <>
            <PageTitle
                eyebrow="MISSION D’AUDIT & CONFORMITÉ"
                title="Espace de consultation certifié"
                subtitle="Consultez les dossiers validés, les rapports périodiques et le journal d’audit infalsifiable."
            />

            <div className="audit-assurance">
                <span className="assurance-icon"><Fingerprint size={20} /></span>
                <div>
                    <b>Accès en lecture seule activé</b>
                    <span>Périmètre de consultation limité · tous les exports sont filigranés et journalisés.</span>
                </div>
                <span className="status success"><i /> Sécurisé</span>
            </div>

            <div className="stats-grid">
                <StatCard label="Rapports disponibles" value="08" note="Année 2024 — 2026" icon={<FileSpreadsheet size={18} />} tone="green" />
                <StatCard label="Période accessible" value="3 ans" note="01 janv. 2024 — 31 déc. 2026" icon={<CalendarDays size={18} />} tone="lavender" />
                <StatCard label="Dossiers partagés" value="124" note="Périmètre défini par la DRH" icon={<Archive size={18} />} tone="amber" />
                <StatCard label="Exports consultés" value="02" note="Depuis votre dernière connexion" icon={<Fingerprint size={18} />} tone="rose" />
            </div>

            <section className="card">
                <div className="section-head">
                    <div>
                        <h2>Accès rapide aux éléments d’audit</h2>
                        <p>Consultation non-modifiable · chaque accès est tracé</p>
                    </div>
                </div>
                <div className="audit-shortcuts">
                    <button onClick={() => navigate('/Navigation/Auditeur/RapportsAudit')}>
                        <FileSpreadsheet size={19} />
                        <span><b>Rapports certifiés</b><small>8 rapports · PDF filigranés</small></span>
                        <ArrowRight size={16} />
                    </button>
                    <button onClick={() => navigate('/Navigation/Auditeur/JournalAudit')}>
                        <Fingerprint size={19} />
                        <span><b>Journal chronologique</b><small>Vérifications d’intégrité incluses</small></span>
                        <ArrowRight size={16} />
                    </button>
                    <button onClick={() => navigate('/Navigation/Auditeur/DossiersConsultables')}>
                        <Archive size={19} />
                        <span><b>Dossiers partagés</b><small>Périmètre DRH · lecture seule</small></span>
                        <ArrowRight size={16} />
                    </button>
                </div>
            </section>

            <div className="notice notice-info">
                <ShieldCheck size={18} />
                <span><b>Protection des données personnelles.</b> Les pièces médicales et justificatifs sensibles ne sont pas visibles dans cet espace.</span>
            </div>
        </>
    );
}
