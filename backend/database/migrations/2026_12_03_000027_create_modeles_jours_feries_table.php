<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS modeles_jours_feries (
  code VARCHAR(40) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  type_regle ENUM('fixe','paques_relatif','annonce','decrete') NOT NULL,
  mois TINYINT UNSIGNED NULL,
  jour TINYINT UNSIGNED NULL,
  decalage_paques SMALLINT NULL,
  chome BOOLEAN NOT NULL DEFAULT TRUE,
  paye BOOLEAN NOT NULL DEFAULT TRUE,
  date_effet DATE NOT NULL,
  date_fin_effet DATE NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (code),
  CONSTRAINT ctrl_modele_ferie_fixe CHECK (type_regle <> 'fixe' OR (mois BETWEEN 1 AND 12 AND jour BETWEEN 1 AND 31)),
  CONSTRAINT ctrl_modele_ferie_paques CHECK (type_regle <> 'paques_relatif' OR decalage_paques IS NOT NULL),
  CONSTRAINT ctrl_modele_ferie_dates CHECK (date_fin_effet IS NULL OR date_fin_effet >= date_effet)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('modeles_jours_feries');
        Schema::enableForeignKeyConstraints();
    }
};
