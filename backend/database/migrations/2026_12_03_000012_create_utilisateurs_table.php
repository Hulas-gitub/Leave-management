<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS utilisateurs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifiant VARCHAR(60) NOT NULL,
  nom VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL,
  matricule VARCHAR(20) NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  double_authentification_active BOOLEAN NOT NULL DEFAULT FALSE,
  secret_double_authentification_chiffre TEXT NULL,
  statut ENUM('actif','verrouille','desactive','expire') NOT NULL DEFAULT 'actif',
  echecs_consecutifs SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  verrouille_jusqu_au DATETIME NULL,
  changement_mdp_obligatoire BOOLEAN NOT NULL DEFAULT TRUE,
  date_expiration DATE NULL,
  cumul_autorise_par BIGINT UNSIGNED NULL,
  dernier_acces DATETIME NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modifie_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  supprime BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_utilisateur_identifiant (identifiant),
  UNIQUE KEY uniq_utilisateur_email (email),
  UNIQUE KEY uniq_utilisateur_agent (matricule),
  KEY idx_utilisateur_statut (statut, date_expiration),
  KEY idx_utilisateur_verrouillage (verrouille_jusqu_au),
  CONSTRAINT fk_utilisateur_cumul FOREIGN KEY (cumul_autorise_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
  CONSTRAINT ctrl_utilisateur_identifiant CHECK (CHAR_LENGTH(TRIM(identifiant)) > 0),
  CONSTRAINT ctrl_utilisateur_email CHECK (LOWER(TRIM(email)) REGEXP '^[^@[:space:]]+@sgs-gabon\\.com$'),
  CONSTRAINT ctrl_utilisateur_double_authentification CHECK (double_authentification_active = FALSE OR secret_double_authentification_chiffre IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL
        );
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('utilisateurs');
        Schema::enableForeignKeyConstraints();
    }
};
