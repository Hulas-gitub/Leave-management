<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS retours_paie (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  lot_id BIGINT UNSIGNED NOT NULL,
  fichier VARCHAR(255) NOT NULL,
  depose_par BIGINT UNSIGNED NOT NULL,
  depose_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nb_traites INT UNSIGNED NOT NULL DEFAULT 0,
  nb_rejets INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_retour_lot_date (lot_id, depose_le),
  CONSTRAINT fk_retour_lot FOREIGN KEY (lot_id) REFERENCES lots_exportation(id) ON DELETE RESTRICT,
  CONSTRAINT fk_retour_deposant FOREIGN KEY (depose_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('retours_paie');
        Schema::enableForeignKeyConstraints();
    }
};
