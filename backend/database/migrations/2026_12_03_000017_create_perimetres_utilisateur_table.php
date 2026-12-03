<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS perimetres_utilisateur (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id BIGINT UNSIGNED NOT NULL,
  unite_code VARCHAR(30) NULL,
  zone_code VARCHAR(20) NULL,
  cle_perimetre VARCHAR(60) GENERATED ALWAYS AS (CONCAT(IFNULL(unite_code, ''), '|', IFNULL(zone_code, ''))) VIRTUAL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_perimetre (utilisateur_id, cle_perimetre),
  KEY idx_perimetre_unite (unite_code, utilisateur_id),
  KEY idx_perimetre_zone (zone_code, utilisateur_id),
  CONSTRAINT fk_perimetre_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  CONSTRAINT fk_perimetre_unite FOREIGN KEY (unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_perimetre_zone FOREIGN KEY (zone_code) REFERENCES zones_affectation(code) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT ctrl_perimetre_un_seul CHECK ((unite_code IS NULL) <> (zone_code IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('perimetres_utilisateur');
        Schema::enableForeignKeyConstraints();
    }
};
