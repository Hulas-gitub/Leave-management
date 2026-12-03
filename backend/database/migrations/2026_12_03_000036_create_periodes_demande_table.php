<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS periodes_demande (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  demande_numero VARCHAR(30) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  jours DECIMAL(6,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_periode_demande_dates (demande_numero, date_debut, date_fin),
  CONSTRAINT fk_periode_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_periode_dates CHECK (date_fin >= date_debut AND jours > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('periodes_demande');
        Schema::enableForeignKeyConstraints();
    }
};
