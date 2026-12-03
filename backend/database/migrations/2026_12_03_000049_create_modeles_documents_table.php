<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS modeles_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  version SMALLINT UNSIGNED NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  chemin_fichier VARCHAR(255) NOT NULL,
  empreinte CHAR(64) NOT NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  cree_par BIGINT UNSIGNED NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_modele_version (code, version),
  UNIQUE KEY uniq_modele_id_version (id, version),
  KEY idx_modele_actif (code, actif),
  CONSTRAINT fk_modele_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('modeles_documents');
        Schema::enableForeignKeyConstraints();
    }
};
