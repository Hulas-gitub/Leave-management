'use client';
import { ArrowDownToLine, Check, FileSpreadsheet, ShieldCheck } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function ImportPersonnelChef() {
    useDocumentTitle('Import du personnel · Chef de service');
    const { importProcessed, setImportProcessed, record, notify } = useLeave();

    return (
        <>
            <PageTitle
                eyebrow="CONSULTATION DES IMPORTS"
                title="Import du personnel du service"
                subtitle="Vérifiez les données importées depuis le fichier central de reprise."
            />

            <div className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Dernière reprise effectuée</h2>
                        <p>Fichier central 2026 · service exploitation & technique</p>
                    </div>
                    <span className="status success"><i /> Synchronisé DRH</span>
                </div>
                <div className="notice notice-info">
                    <ShieldCheck size={18} />
                    <span>Les informations des fiches agents correspondent au registre officiel validé par la DRH.</span>
                </div>
            </div>
        </>
    );
}
