<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS conges_maternite (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  date_presumee_accouchement DATE NOT NULL,
  date_accouchement_reelle DATE NULL,
  nombre_naissances TINYINT UNSIGNED NOT NULL DEFAULT 1,
  prolongation_maladie BOOLEAN NOT NULL DEFAULT FALSE,
  semaines_prenatal TINYINT UNSIGNED NOT NULL DEFAULT 6,
  semaines_postnatal TINYINT UNSIGNED NOT NULL DEFAULT 8,
  semaines_prolongation_maladie TINYINT UNSIGNED NOT NULL DEFAULT 0,
  semaines_supplementaires_naissances_multiples TINYINT UNSIGNED NOT NULL DEFAULT 0,
  date_debut_prenatal DATE NULL,
  date_fin_prenatal DATE NULL,
  date_debut_postnatal DATE NULL,
  date_fin_postnatal DATE NULL,
  rappel_envoye BOOLEAN NOT NULL DEFAULT FALSE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_maternite_demande (demande_numero),
  KEY idx_maternite_date_presumee (date_presumee_accouchement),
  KEY idx_maternite_rappel (rappel_envoye, date_fin_postnatal),
  CONSTRAINT fk_maternite_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_maternite_naissances CHECK (nombre_naissances >= 1),
  CONSTRAINT ctrl_maternite_prolongation CHECK (prolongation_maladie = TRUE OR semaines_prolongation_maladie = 0),
  CONSTRAINT ctrl_maternite_multiples CHECK (nombre_naissances > 1 OR semaines_supplementaires_naissances_multiples = 0),
  CONSTRAINT ctrl_maternite_dates_prenatal CHECK (date_debut_prenatal IS NULL OR date_fin_prenatal IS NULL OR date_fin_prenatal >= date_debut_prenatal),
  CONSTRAINT ctrl_maternite_dates_postnatal CHECK (date_debut_postnatal IS NULL OR date_fin_postnatal IS NULL OR date_fin_postnatal >= date_debut_postnatal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('conges_maternite');
        Schema::enableForeignKeyConstraints();
    }
};
