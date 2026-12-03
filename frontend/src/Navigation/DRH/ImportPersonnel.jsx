'use client';
import { ArrowDownToLine, Check, CheckCheck, FileSpreadsheet, ShieldCheck } from 'lucide-react';
import { PageTitle, Status } from '@/Component/ComposantsCommuns';
import { useLeave } from '@/utils/LeaveContext';
import { useDocumentTitle } from '@/utils/useDocumentTitle';

export default function ImportPersonnelDRH() {
    useDocumentTitle('Import du personnel · DRH');
    const { importProcessed, setImportProcessed, record, notify } = useLeave();

    const handleProcess = () => {
        setImportProcessed(true);
        record('a validé une simulation d’importation de personnel et de soldes');
        notify('Simulation validée : soldes importés enregistrés.');
    };

    return (
        <>
            <PageTitle
                eyebrow="REPRISE DES DONNÉES · RH"
                title="Import du personnel, soldes et congés"
                subtitle="Importez le fichier Excel officiel pour mettre à jour la liste des agents et initialiser les soldes d'ouverture."
            />

            <div className="import-grid">
                <section className="card import-card">
                    <div className="section-head">
                        <div>
                            <h2>Fichier source</h2>
                            <p>Fichier Excel modèle ou extrait SIRH</p>
                        </div>
                    </div>
                    <div className="import-dropzone">
                        <FileSpreadsheet size={36} />
                        <b>LISTE-DES-DEPARTS-EN-CONGE-2026.xlsx</b>
                        <span>Fichier prêt pour le traitement (346 Ko)</span>
                        <button className="button button-quiet button-small" onClick={() => setImportProcessed(false)}>
                            Recharger le fichier
                        </button>
                    </div>
                </section>

                <section className="card import-card">
                    <div className="section-head">
                        <div>
                            <h2>Règles de reprise</h2>
                            <p>Contrôles appliqués lors de l'import</p>
                        </div>
                    </div>
                    <div className="setting-row"><span>Remplacement des soldes d'ouverture sans double crédit</span><Status status="Appliqué" /></div>
                    <div className="setting-row"><span>Vérification de l'unicité des matricules</span><Status status="Vérifié" /></div>
                    <div className="setting-row"><span>Calcul automatique de l'ancienneté</span><Status status="Actif" /></div>
                    <div className="modal-actions" style={{ marginTop: 16 }}>
                        <button className="button button-primary" onClick={handleProcess}>
                            <Check size={16} /> Lancer la simulation d'import
                        </button>
                    </div>
                </section>
            </div>

            {importProcessed && (
                <section className="card list-card" style={{ marginTop: 20 }}>
                    <div className="section-head">
                        <div>
                            <h2>Résultat de la simulation</h2>
                            <p>7 fiches agents prêtes à être intégrées au registre</p>
                        </div>
                        <span className="status success"><i /> Données conformes</span>
                    </div>
                    <div className="notice notice-info">
                        <ShieldCheck size={18} />
                        <span>Les soldes d’ouverture importés remplacent les valeurs précédentes sans risque de cumul erroné.</span>
                    </div>
                </section>
            )}
        </>
    );
}
