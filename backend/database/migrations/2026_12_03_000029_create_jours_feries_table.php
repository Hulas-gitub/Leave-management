<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS jours_feries (
  date_jour DATE NOT NULL,
  annee SMALLINT UNSIGNED GENERATED ALWAYS AS (YEAR(date_jour)) STORED,
  libelle VARCHAR(150) NOT NULL,
  source ENUM('fixe','calcule','sous_annonce','decrete') NOT NULL,
  modele_code VARCHAR(40) NULL,
  chome BOOLEAN NOT NULL DEFAULT TRUE,
  paye BOOLEAN NOT NULL DEFAULT TRUE,
  recuperable BOOLEAN NOT NULL DEFAULT FALSE,
  reference_communique VARCHAR(200) NULL,
  publie_le DATE NULL,
  saisi_par BIGINT UNSIGNED NOT NULL,
  saisi_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (date_jour),
  KEY idx_jour_ferie_annee_actif (annee, actif, chome),
  CONSTRAINT fk_jour_ferie_modele FOREIGN KEY (modele_code) REFERENCES modeles_jours_feries(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_jour_ferie_auteur FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_jour_ferie_reference CHECK (source NOT IN ('sous_annonce','decrete') OR reference_communique IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('jours_feries');
        Schema::enableForeignKeyConstraints();
    }
};
