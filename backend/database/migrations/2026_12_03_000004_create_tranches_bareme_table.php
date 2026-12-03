<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS tranches_bareme (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  bareme_id BIGINT UNSIGNED NOT NULL,
  annees_min SMALLINT UNSIGNED NOT NULL,
  annees_max SMALLINT UNSIGNED NULL,
  jours DECIMAL(6,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_tranche_bareme_min (bareme_id, annees_min),
  KEY idx_tranche_bareme_range (bareme_id, annees_min, annees_max),
  CONSTRAINT fk_tranche_bareme FOREIGN KEY (bareme_id) REFERENCES baremes(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_tranche_annees CHECK (annees_max IS NULL OR annees_max >= annees_min),
  CONSTRAINT ctrl_tranche_jours CHECK (jours >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('tranches_bareme');
        Schema::enableForeignKeyConstraints();
    }
};
