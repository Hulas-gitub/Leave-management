<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS role_utilisateur (
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  role_code VARCHAR(30) NOT NULL,
  attribue_par BIGINT UNSIGNED NULL,
  attribue_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, role_code),
  KEY idx_role_utilisateur_role (role_code, utilisateur_id),
  CONSTRAINT fk_role_utilisateur_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_utilisateur_role FOREIGN KEY (role_code) REFERENCES roles(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_role_utilisateur_attribue FOREIGN KEY (attribue_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('role_utilisateur');
        Schema::enableForeignKeyConstraints();
    }
};
