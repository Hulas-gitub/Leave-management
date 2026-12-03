<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS evenements_permission (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  date_effet DATE NOT NULL,
  renseigne BOOLEAN NOT NULL DEFAULT FALSE,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_evenement_permission_version (code, date_effet),
  KEY idx_evenement_permission_actif (actif, date_effet),
  CONSTRAINT ctrl_evenement_permission_libelle CHECK (CHAR_LENGTH(TRIM(libelle)) > 0),
  CONSTRAINT ctrl_evenement_permission_jours CHECK (jours >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('evenements_permission');
        Schema::enableForeignKeyConstraints();
    }
};
