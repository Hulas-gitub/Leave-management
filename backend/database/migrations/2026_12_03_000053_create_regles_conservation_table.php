<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS regles_conservation (
  type_piece VARCHAR(40) NOT NULL,
  duree_annees SMALLINT UNSIGNED NOT NULL,
  action_fin ENUM('archiver','detruire','revue') NOT NULL DEFAULT 'revue',
  actif BOOLEAN NOT NULL DEFAULT TRUE,
  PRIMARY KEY (type_piece)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('regles_conservation');
        Schema::enableForeignKeyConstraints();
    }
};
