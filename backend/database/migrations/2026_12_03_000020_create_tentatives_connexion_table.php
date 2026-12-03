<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS tentatives_connexion (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifiant VARCHAR(60) NOT NULL,
  utilisateur_id BIGINT UNSIGNED NULL,
  adresse_ip VARCHAR(45) NULL,
  succes BOOLEAN NOT NULL,
  motif VARCHAR(60) NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tentative_identifiant_date (identifiant, cree_le),
  KEY idx_tentative_ip_date (adresse_ip, cree_le),
  CONSTRAINT fk_tentative_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('tentatives_connexion');
        Schema::enableForeignKeyConstraints();
    }
};
