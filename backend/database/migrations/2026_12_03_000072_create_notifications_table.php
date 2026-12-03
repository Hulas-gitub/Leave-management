<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  destinataire_id BIGINT UNSIGNED NOT NULL,
  type VARCHAR(50) NOT NULL,
  canal ENUM('application','courriel') NOT NULL DEFAULT 'application',
  priorite ENUM('normale','haute') NOT NULL DEFAULT 'normale',
  objet_type VARCHAR(60) NULL,
  objet_cle VARCHAR(64) NULL,
  lien VARCHAR(255) NULL,
  message VARCHAR(255) NOT NULL,
  lu BOOLEAN NOT NULL DEFAULT FALSE,
  date_notification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  envoye_le DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_notification_destinataire_lu_date (destinataire_id, lu, date_notification),
  KEY idx_notification_type_date (type, date_notification),
  KEY idx_notification_objet (objet_type, objet_cle),
  CONSTRAINT fk_notification_destinataire FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('notifications');
        Schema::enableForeignKeyConstraints();
    }
};
