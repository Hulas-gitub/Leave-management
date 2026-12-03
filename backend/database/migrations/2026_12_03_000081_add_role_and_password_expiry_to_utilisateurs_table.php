<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            if (! Schema::hasColumn('utilisateurs', 'role_code')) {
                $table->string('role_code', 30)->nullable()->after('matricule');
                $table->foreign('role_code', 'fk_utilisateur_role')
                    ->references('code')
                    ->on('roles')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }

            if (! Schema::hasColumn('utilisateurs', 'mot_de_passe_expire_le')) {
                $table->dateTime('mot_de_passe_expire_le')->nullable()->after('changement_mdp_obligatoire');
            }
        });
    }

    public function down(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropForeign('fk_utilisateur_role');
            $table->dropColumn(['role_code', 'mot_de_passe_expire_le']);
        });
    }
};
