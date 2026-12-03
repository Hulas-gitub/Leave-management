<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS lots_validation (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  niveau ENUM('niveau1','approbation') NOT NULL,
  unite_code VARCHAR(30) NULL,
  nb_demandes INT UNSIGNED NOT NULL DEFAULT 0,
  commentaire VARCHAR(255) NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lot_validation_date (cree_le),
  CONSTRAINT fk_lot_validation_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_lot_validation_auteur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lots_validation');
        Schema::enableForeignKeyConstraints();
    }
};
