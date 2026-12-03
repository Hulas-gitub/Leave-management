<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS observations_plan (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_id BIGINT UNSIGNED NOT NULL,
  auteur_id BIGINT UNSIGNED NOT NULL,
  unite_code VARCHAR(30) NULL,
  texte TEXT NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_observation_plan_date (plan_id, cree_le),
  KEY idx_observation_unite (unite_code, cree_le),
  CONSTRAINT fk_observation_plan FOREIGN KEY (plan_id) REFERENCES plans_conges(id) ON DELETE RESTRICT,
  CONSTRAINT fk_observation_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_observation_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT ctrl_observation_texte CHECK (CHAR_LENGTH(TRIM(texte)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('observations_plan');
        Schema::enableForeignKeyConstraints();
    }
};
