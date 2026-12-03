<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS definitions_rapports (
  code VARCHAR(30) NOT NULL,
  libelle VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  roles_autorises JSON NULL,
  parametres_schema JSON NULL,
  filigrane BOOLEAN NOT NULL DEFAULT TRUE,
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('definitions_rapports');
        Schema::enableForeignKeyConstraints();
    }
};
