<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            if (! Schema::hasColumn('utilisateurs', 'direction_code')) {
                $table->string('direction_code', 30)->nullable()->after('matricule');
                $table->foreign('direction_code', 'fk_utilisateur_direction')
                    ->references('code')
                    ->on('unites_organisation')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }

            if (! Schema::hasColumn('utilisateurs', 'agence_code')) {
                $table->string('agence_code', 30)->nullable()->after('direction_code');
                $table->foreign('agence_code', 'fk_utilisateur_agence')
                    ->references('code')
                    ->on('unites_organisation')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }

            if (! Schema::hasColumn('utilisateurs', 'service_code')) {
                $table->string('service_code', 30)->nullable()->after('agence_code');
                $table->foreign('service_code', 'fk_utilisateur_service')
                    ->references('code')
                    ->on('unites_organisation')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }

            if (! Schema::hasColumn('utilisateurs', 'zone_code')) {
                $table->string('zone_code', 20)->nullable()->after('service_code');
                $table->foreign('zone_code', 'fk_utilisateur_zone')
                    ->references('code')
                    ->on('zones_affectation')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }

            if (! Schema::hasColumn('utilisateurs', 'poste_id')) {
                $table->unsignedBigInteger('poste_id')->nullable()->after('zone_code');
                $table->foreign('poste_id', 'fk_utilisateur_poste')
                    ->references('id')
                    ->on('postes')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            }

            if (! Schema::hasColumn('utilisateurs', 'poste_libelle')) {
                $table->string('poste_libelle', 200)->nullable()->after('poste_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropForeign('fk_utilisateur_direction');
            $table->dropForeign('fk_utilisateur_agence');
            $table->dropForeign('fk_utilisateur_service');
            $table->dropForeign('fk_utilisateur_zone');
            $table->dropForeign('fk_utilisateur_poste');
            $table->dropColumn([
                'direction_code',
                'agence_code',
                'service_code',
                'zone_code',
                'poste_id',
                'poste_libelle',
            ]);
        });
    }
};
