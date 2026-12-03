<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\HistoriqueMotDePasse;
use App\Models\UniteOrganisation;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Crée le compte Administrateur initial (et sa fiche agent associée, matricule 261180).
     */
    public function run(): void
    {
        $email = 'hulas.djyembi@sgs-gabon.com';
        $matricule = '261180';

        // Garantit que la Direction des Systèmes d'Information (DSI) existe pour l'administrateur
        $direction = UniteOrganisation::query()->firstOrCreate(
            ['code' => 'DSI'],
            [
                'type'            => 'direction',
                'libelle'         => 'Direction des Systèmes d’Information',
                'ordre_affichage' => 1,
                'actif'           => true,
                'supprime'        => false,
            ]
        );

        // Crée ou met à jour la fiche Agent correspondante (contrainte fk_utilisateur_agent)
        $agent = Agent::query()->firstOrCreate(
            ['matricule' => $matricule],
            [
                'nom'               => 'Djyembi',
                'prenoms'           => 'Hulas',
                'unite_code'        => $direction->code,
                'poste_libelle'     => 'Administrateur Système',
                'statut'            => 'actif',
                'dossier_incomplet' => true,
                'email'             => $email,
                'supprime'          => false,
            ]
        );
        if ($agent->unite_code !== $direction->code) {
            $agent->forceFill(['unite_code' => $direction->code])->save();
        }

        $admin = Utilisateur::query()->firstOrNew(['email' => $email]);

        if (! $admin->exists) {
            $admin->fill([
                'identifiant' => 'hulas.djyembi',
                'nom' => 'Hulas Djyembi',
                'email' => $email,
                'matricule' => $matricule,
                'role_code' => 'administrateur',
                'direction_code' => $direction->code,
                'poste_libelle' => 'Administrateur Système',
                'mot_de_passe' => Hash::make('Gabon@2026'),
                'double_authentification_active' => false,
                'statut' => 'actif',
                'echecs_consecutifs' => 0,
                'changement_mdp_obligatoire' => false,
                'mot_de_passe_expire_le' => now()->addMonths(6),
                'supprime' => false,
            ]);
            $admin->save();

            HistoriqueMotDePasse::create([
                'utilisateur_id' => $admin->id,
                'empreinte' => $admin->mot_de_passe,
                'date' => now(),
            ]);
        } else {
            $admin->forceFill([
                'matricule'              => $admin->matricule ?: $matricule,
                'role_code'              => $admin->role_code ?: 'administrateur',
                'direction_code'         => $direction->code,
                'poste_libelle'          => $admin->poste_libelle ?? 'Administrateur Système',
                'mot_de_passe_expire_le' => $admin->mot_de_passe_expire_le ?? now()->addMonths(6),
            ])->save();
        }

        if (! $admin->roles()->where('roles.code', 'administrateur')->exists()) {
            $admin->roles()->attach('administrateur', [
                'attribue_le' => now(),
            ]);
        }
    }
}
