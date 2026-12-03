<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS lignes_tableau (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tableau_id BIGINT UNSIGNED NOT NULL,
  demande_numero VARCHAR(30) NOT NULL,
  rang SMALLINT UNSIGNED NOT NULL,
  valeurs JSON NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_ligne_tableau_rang (tableau_id, rang),
  UNIQUE KEY uniq_ligne_tableau_demande (tableau_id, demande_numero),
  CONSTRAINT fk_ligne_tableau_tableau FOREIGN KEY (tableau_id) REFERENCES tableaux_mensuels(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ligne_tableau_demande FOREIGN KEY (demande_numero) REFERENCES demandes_conge(numero) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('lignes_tableau');
        Schema::enableForeignKeyConstraints();
    }
};
