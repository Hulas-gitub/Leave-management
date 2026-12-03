<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS sauvegardes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type ENUM('complete','incrementale') NOT NULL,
  debut DATETIME NOT NULL,
  fin DATETIME NULL,
  taille_octets BIGINT UNSIGNED NULL,
  statut ENUM('en_cours','reussie','echec') NOT NULL DEFAULT 'en_cours',
  chemin VARCHAR(255) NULL,
  empreinte CHAR(64) NULL,
  test_restauration_le DATETIME NULL,
  test_restauration_ok BOOLEAN NULL,
  PRIMARY KEY (id),
  KEY idx_sauvegarde_date (debut, statut),
  CONSTRAINT ctrl_sauvegarde_dates CHECK (fin IS NULL OR fin >= debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('sauvegardes');
        Schema::enableForeignKeyConstraints();
    }
};
