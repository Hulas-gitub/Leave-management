<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS droit_role (
  role_code VARCHAR(30) NOT NULL,
  droit_code VARCHAR(80) NOT NULL,
  PRIMARY KEY (role_code, droit_code),
  CONSTRAINT fk_droit_role_role FOREIGN KEY (role_code) REFERENCES roles(code) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_droit_role_droit FOREIGN KEY (droit_code) REFERENCES droits(code) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('droit_role');
        Schema::enableForeignKeyConstraints();
    }
};
