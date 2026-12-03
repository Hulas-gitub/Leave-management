<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS suppleances (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  delegant_id BIGINT UNSIGNED NOT NULL,
  suppleant_id BIGINT UNSIGNED NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  perimetre_unite_code VARCHAR(30) NOT NULL,
  cree_par BIGINT UNSIGNED NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_suppleance_perimetre_dates (perimetre_unite_code, date_debut, date_fin),
  KEY idx_suppleance_suppleant_dates (suppleant_id, date_debut, date_fin),
  CONSTRAINT fk_suppleance_delegant FOREIGN KEY (delegant_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_suppleance_suppleant FOREIGN KEY (suppleant_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT fk_suppleance_unite FOREIGN KEY (perimetre_unite_code) REFERENCES unites_organisation(code) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_suppleance_createur FOREIGN KEY (cree_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_suppleance_dates CHECK (date_fin >= date_debut),
  CONSTRAINT ctrl_suppleance_user CHECK (delegant_id <> suppleant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('suppleances');
        Schema::enableForeignKeyConstraints();
    }
};
