<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS taches_planifiees (
  code VARCHAR(50) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  frequence VARCHAR(60) NOT NULL,
  derniere_execution DATETIME NULL,
  dernier_statut ENUM('succes','echec','en_cours') NULL,
  dernier_message VARCHAR(255) NULL,
  prochaine_execution DATETIME NULL,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('taches_planifiees');
        Schema::enableForeignKeyConstraints();
    }
};
