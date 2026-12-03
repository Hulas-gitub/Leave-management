<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS conges_collectifs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle VARCHAR(150) NOT NULL,
  perimetre_unite_code VARCHAR(30) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  statut ENUM('brouillon','soumis','valide','annule') NOT NULL DEFAULT 'brouillon',
  cree_par BIGINT UNSIGNED NOT NULL,
  valide_par BIGINT UNSIGNED NULL,
  valide_le DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_conge_collectif_unite_dates (perimetre_unite_code, date_debut, date_fin),
  KEY idx_conge_collectif_statut (statut, date_debut),
  CONSTRAINT fk_conge_collectif_unite FOREIGN KEY (perimetre_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_conge_collectif_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_conge_collectif_validateur FOREIGN KEY (valide_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_conge_collectif_dates CHECK (date_fin >= date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('conges_collectifs');
        Schema::enableForeignKeyConstraints();
    }
};
