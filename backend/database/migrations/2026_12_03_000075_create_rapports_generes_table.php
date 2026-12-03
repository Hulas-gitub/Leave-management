<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS rapports_generes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rapport_code VARCHAR(30) NOT NULL,
  parametres JSON NULL,
  a_la_date DATE NULL,
  format ENUM('pdf','xlsx') NOT NULL,
  fichier_chiffre VARCHAR(255) NOT NULL,
  empreinte CHAR(64) NOT NULL,
  genere_par BIGINT UNSIGNED NOT NULL,
  genere_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rapport_genere_code_date (rapport_code, genere_le),
  KEY idx_rapport_genere_auteur (genere_par, genere_le),
  CONSTRAINT fk_rapport_genere_definition FOREIGN KEY (rapport_code) REFERENCES definitions_rapports(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_rapport_genere_auteur FOREIGN KEY (genere_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('rapports_generes');
        Schema::enableForeignKeyConstraints();
    }
};
