<?php

use App\Http\Controllers\Admin\JournalAuditController;
use App\Http\Controllers\Admin\OrganisationController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\UtilisateurController;
use App\Http\Controllers\Admin\VueGlobaleController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| RATE LIMITERS (Protection contre la force brute & abus)
|--------------------------------------------------------------------------
*/

// Limiteur pour les tentatives de connexion (max 5 tentatives par minute)
RateLimiter::for('login', function (Request $request) {
    return Limit::perMinute(5)->by(($request->input('email') ?? $request->input('identifiant')) . '|' . $request->ip());
});

// Limiteur pour la vérification du code 2FA à 8 chiffres (max 5 tentatives par 10 minutes)
RateLimiter::for('otp', function (Request $request) {
    return Limit::perMinutes(10, 5)->by($request->input('email') . '|' . $request->ip());
});

// Limiteur pour la demande d'envoi de code de récupération (max 3 envois par 15 minutes)
RateLimiter::for('forgot-password', function (Request $request) {
    return Limit::perMinutes(15, 3)->by($request->ip());
});

/*
|--------------------------------------------------------------------------
| ROUTES PUBLIQUES
|--------------------------------------------------------------------------
*/

// Route de test de santé
Route::get('/ping', function () {
    return response()->json([
        'status'  => 'success',
        'message' => 'API LEAVE Management opérationnelle',
        'time'    => now()->toIso8601String(),
    ]);
});

// Authentification (avec protection anti-bruteforce)
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:forgot-password');
    Route::post('/verify-code', [AuthController::class, 'verifyCode'])->middleware('throttle:otp');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:otp');
});

/*
|--------------------------------------------------------------------------
| ROUTES PROTÉGÉES PAR SANCTUM + COMPTE ACTIF + CONTRÔLE STRICT DES 7 RÔLES
|--------------------------------------------------------------------------
| Durée de validité du token : 2 heures (120 minutes)
| Cloisonnement strict : chaque espace n'est accessible qu'au rôle autorisé.
*/
Route::middleware(['auth:sanctum', 'active'])->group(function () {

    // Profil de l'utilisateur connecté & Déconnexion
    Route::get('/auth/user', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    // Espace 1 : Administrateur (technique & comptes uniquement)
    Route::middleware('role:administrateur')->prefix('admin')->group(function () {
        Route::get('/test', fn () => response()->json(['message' => 'Espace Administrateur autorisé']));
        Route::get('/vue-globale', [VueGlobaleController::class, 'index']);
        Route::get('/journal-audit', [JournalAuditController::class, 'index']);
        Route::get('/journal-audit/integrite', [JournalAuditController::class, 'verifyIntegrity']);
        Route::get('/utilisateurs', [UtilisateurController::class, 'index']);
        Route::post('/utilisateurs', [UtilisateurController::class, 'store']);
        Route::put('/utilisateurs/{id}', [UtilisateurController::class, 'update']);
        Route::patch('/utilisateurs/{id}/statut', [UtilisateurController::class, 'toggleStatus']);
        Route::delete('/utilisateurs/{id}', [UtilisateurController::class, 'destroy']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::get('/organisation-options', [AuthController::class, 'organisationOptions']);

        // Gestion des directions, agences, services, zones d'affectation et postes
        Route::get('/organisation', [OrganisationController::class, 'index']);
        Route::post('/organisation/unites', [OrganisationController::class, 'storeUnite']);
        Route::put('/organisation/unites/{code}', [OrganisationController::class, 'updateUnite']);
        Route::delete('/organisation/unites/{code}', [OrganisationController::class, 'destroyUnite']);
        Route::post('/organisation/zones', [OrganisationController::class, 'storeZone']);
        Route::put('/organisation/zones/{code}', [OrganisationController::class, 'updateZone']);
        Route::post('/organisation/postes', [OrganisationController::class, 'storePoste']);
        Route::put('/organisation/postes/{id}', [OrganisationController::class, 'updatePoste']);

        // Gestion des sessions utilisateurs
        Route::get('/sessions', [SessionController::class, 'index']);
        Route::post('/sessions/{sessionId}/revoke', [SessionController::class, 'revoke']);
        Route::post('/sessions/utilisateur/{userId}/revoke-all', [SessionController::class, 'revokeAllForUser']);
    });

    // Espace 2 : Direction des Ressources Humaines (DRH)
    Route::middleware('role:drh')->prefix('drh')->group(function () {
        Route::get('/test', fn () => response()->json(['message' => 'Espace DRH autorisé']));
    });

    // Espace 3 : Chef de Service
    Route::middleware('role:chef_service')->prefix('chef-service')->group(function () {
        Route::get('/test', fn () => response()->json(['message' => 'Espace Chef de Service autorisé']));
    });

    // Espace 4 : Gestionnaire des Congés
    Route::middleware('role:gestionnaire')->prefix('gestionnaire')->group(function () {
        Route::get('/test', fn () => response()->json(['message' => 'Espace Gestionnaire autorisé']));
    });

    // Espace 5 : Paie
    Route::middleware('role:paie')->prefix('paie')->group(function () {
        Route::get('/test', fn () => response()->json(['message' => 'Espace Paie autorisé']));
    });

    // Espace 6 : Auditeur
    Route::middleware('role:auditeur')->prefix('auditeur')->group(function () {
        Route::get('/test', fn () => response()->json(['message' => 'Espace Auditeur autorisé']));
    });

    // Espace 7 : Direction Générale (DG)
    Route::middleware('role:direction')->prefix('dg')->group(function () {
        Route::get('/test', fn () => response()->json(['message' => 'Espace Direction Générale autorisé']));
    });
});
