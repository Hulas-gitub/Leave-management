<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS sessions_utilisateur (
  session_id VARCHAR(100) NOT NULL,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  adresse_ip VARCHAR(45) NULL,
  navigateur VARCHAR(255) NULL,
  debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  derniere_activite DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expire_le DATETIME NOT NULL,
  revoquee_le DATETIME NULL,
  revoquee_par BIGINT UNSIGNED NULL,
  PRIMARY KEY (session_id),
  KEY idx_session_utilisateur (utilisateur_id, expire_le),
  CONSTRAINT fk_session_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_session_revocateur FOREIGN KEY (revoquee_par) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('sessions_utilisateur');
        Schema::enableForeignKeyConstraints();
    }
};
