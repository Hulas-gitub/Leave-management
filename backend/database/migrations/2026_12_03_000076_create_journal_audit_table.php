<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS journal_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  horodatage DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  utilisateur_id BIGINT UNSIGNED NULL,
  role VARCHAR(30) NOT NULL,
  poste VARCHAR(100) NOT NULL,
  action VARCHAR(60) NOT NULL,
  objet_type VARCHAR(100) NULL,
  objet_cle VARCHAR(64) NULL,
  avant JSON NULL,
  apres JSON NULL,
  empreinte CHAR(64) NOT NULL,
  empreinte_precedente CHAR(64) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_audit_empreinte (empreinte),
  UNIQUE KEY uniq_audit_empreinte_precedente (empreinte_precedente),
  KEY idx_audit_date_user (horodatage, utilisateur_id),
  KEY idx_audit_objet (objet_type, objet_cle, horodatage),
  KEY idx_audit_action_date (action, horodatage),
  CONSTRAINT fk_audit_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('journal_audit');
        Schema::enableForeignKeyConstraints();
    }
};
