'use client';
import { Archive, ArrowDownToLine, CheckCheck, FileText, Upload } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function DocumentsGestionnaire() {
    useDocumentTitle('Numérisation & dossiers · Gestionnaire des congés');
    const { uploaded, setUploaded, notify } = useLeave();

    const handleUpload = () => {
        setUploaded(true);
        notify('Document numérisé et rattaché avec succès.');
    };

    return (
        <>
            <PageTitle
                eyebrow="GESTION DOCUMENTAIRE"
                title="Numérisation & dossiers d’absence"
                subtitle="Rattachez les certificats, avis médicaux ou justificatifs reçus au format papier."
            />

            <section className="card list-card">
                <div className="section-head">
                    <div>
                        <h2>Dossiers documentaires</h2>
                        <p>Pièces justificatives papier reçues</p>
                    </div>
                </div>
                <div className="import-dropzone">
                    <Upload size={36} />
                    <b>Numériser ou joindre une pièce justificative</b>
                    <span>Glissez un fichier PDF ou scan (certificat, convocation)</span>
                    <button className="button button-primary button-small" onClick={handleUpload}>
                        Rattacher au dossier
                    </button>
                </div>

                {uploaded && (
                    <div className="history-row" style={{ marginTop: 16 }}>
                        <span><b>Certificat_reprise_0842.pdf</b><small>Rattaché à CG-2026-0842</small></span>
                        <Status status="Classé" />
                    </div>
                )}
            </section>
        </>
    );
}
