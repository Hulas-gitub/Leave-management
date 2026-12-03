<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS documents_generes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type ENUM('decision','formulaire','attestation_reprise','attestation_conge','notification_refus','fiche_sortie','decision_collective','notification_maternite') NOT NULL,
  numero_ordre VARCHAR(30) NULL,
  matricule VARCHAR(20) NULL,
  demande_numero VARCHAR(30) NULL,
  modele_id BIGINT UNSIGNED NOT NULL,
  version_modele SMALLINT UNSIGNED NOT NULL,
  fichier_chiffre VARCHAR(255) NOT NULL,
  empreinte CHAR(64) NOT NULL,
  signe_scanne_id BIGINT UNSIGNED NULL,
  genere_par BIGINT UNSIGNED NOT NULL,
  genere_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_document_numero (numero_ordre),
  KEY idx_document_agent_date (matricule, genere_le),
  KEY idx_document_demande_type (demande_numero, type),
  CONSTRAINT fk_document_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_document_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_document_modele_version FOREIGN KEY (modele_id, version_modele) REFERENCES modeles_documents(id, version) ON DELETE RESTRICT,
  CONSTRAINT fk_document_scan FOREIGN KEY (signe_scanne_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_document_auteur FOREIGN KEY (genere_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('documents_generes');
        Schema::enableForeignKeyConstraints();
    }
};
