<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS pieces_jointes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule VARCHAR(20) NULL,
  demande_numero VARCHAR(30) NULL,
  type ENUM('formulaire','lettre_demande','certificat_medical','certificat_grossesse','certificat_prolongation','certificat_reprise','attestation_formation','extrait_naissance','decision','attestation','autre') NOT NULL,
  fichier_chiffre VARCHAR(255) NOT NULL,
  nom_origine VARCHAR(255) NOT NULL,
  type_mime VARCHAR(120) NULL,
  taille_octets BIGINT UNSIGNED NULL,
  empreinte CHAR(64) NOT NULL,
  version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  piece_precedente_id BIGINT UNSIGNED NULL,
  sensible BOOLEAN NOT NULL DEFAULT FALSE,
  texte_ocr_chiffre LONGBLOB NULL,
  confiance_moyenne DECIMAL(5,2) NULL,
  statut ENUM('a_verifier','valide','rejete') NOT NULL DEFAULT 'a_verifier',
  date_document DATE NULL,
  conservation_jusqu_au DATE NULL,
  ajoute_par BIGINT UNSIGNED NOT NULL,
  ajoute_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id),
  KEY idx_piece_empreinte (empreinte),
  KEY idx_piece_demande_type (demande_numero, type, statut),
  KEY idx_piece_agent_type (matricule, type, supprime),
  KEY idx_piece_conservation (conservation_jusqu_au, supprime),
  KEY idx_piece_sensible_statut (sensible, statut),
  CONSTRAINT fk_piece_agent FOREIGN KEY (matricule) REFERENCES agents(matricule) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_piece_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_piece_precedente FOREIGN KEY (piece_precedente_id) REFERENCES pieces_jointes(id) ON DELETE RESTRICT,
  CONSTRAINT fk_piece_auteur FOREIGN KEY (ajoute_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_piece_version CHECK (version >= 1),
  CONSTRAINT ctrl_piece_confiance CHECK (confiance_moyenne IS NULL OR confiance_moyenne BETWEEN 0 AND 100),
  CONSTRAINT ctrl_piece_taille CHECK (taille_octets IS NULL OR taille_octets > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('pieces_jointes');
        Schema::enableForeignKeyConstraints();
    }
};
