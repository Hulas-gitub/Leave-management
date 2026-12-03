'use client';
import { ArrowDownToLine, Check, FileSpreadsheet, ShieldCheck } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function ImportPersonnelGestionnaire() {
    useDocumentTitle('Import du personnel · Gestionnaire des congés');
    const { importProcessed, setImportProcessed, record, notify } = useLeave();

    const handleProcess = () => {
        setImportProcessed(true);
        record('a lancé une simulation de reprise');
        notify('Simulation effectuée.');
    };

    return (
        <>
            <PageTitle
                eyebrow="ESPACE TRAITEMENT"
                title="Import du fichier de congés"
                subtitle="Chargez le registre des agents et soldes d’ouverture pour initialiser les droits."
            />

            <div className="import-grid">
                <section className="card import-card">
                    <div className="import-dropzone">
                        <FileSpreadsheet size={36} />
                        <b>LISTE-DES-DEPARTS-EN-CONGE-2026.xlsx</b>
                        <span>Prêt pour analyse</span>
                        <button className="button button-primary" onClick={handleProcess}>
                            <Check size={16} /> Traiter les données
                        </button>
                    </div>
                </section>
            </div>

            {importProcessed && (
                <div className="notice notice-info" style={{ marginTop: 16 }}>
                    <ShieldCheck size={18} />
                    <span>Données validées : le solde importé remplace le solde d'ouverture sans double crédit.</span>
                </div>
            )}
        </>
    );
}
