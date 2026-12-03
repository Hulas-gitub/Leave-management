<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS unites_organisation (
  code VARCHAR(30) NOT NULL,
  parent_code VARCHAR(30) NULL,
  type ENUM('direction','agence','service') NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  ordre_affichage SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  cle_parent VARCHAR(30) GENERATED ALWAYS AS (IFNULL(parent_code, '')) VIRTUAL,
  PRIMARY KEY (code),
  UNIQUE KEY uniq_unite_parent_libelle (cle_parent, libelle),
  KEY idx_unite_parent_type (parent_code, type, actif),
  CONSTRAINT fk_unite_parent FOREIGN KEY (parent_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT ctrl_unite_code CHECK (CHAR_LENGTH(TRIM(code)) > 0),
  CONSTRAINT ctrl_unite_libelle CHECK (CHAR_LENGTH(TRIM(libelle)) > 0),
  CONSTRAINT ctrl_unite_parent CHECK (parent_code IS NULL OR parent_code <> code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('unites_organisation');
        Schema::enableForeignKeyConstraints();
    }
};
