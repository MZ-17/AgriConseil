<?php

use App\Http\Controllers\Api\V1\AppareilController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CodeSmsController;
use App\Http\Controllers\Api\V1\MoiController;
use App\Http\Controllers\Api\V1\MotDePasseController;
use App\Http\Controllers\Api\V1\PingController;
use Illuminate\Support\Facades\Route;

/*
 * Préfixe /api/v1 (bootstrap/app.php). Contrat complet : docs/08-api/openapi.yaml.
 */

Route::get('/ping', PingController::class);

// ---- Authentification (public, limité en nombre d'essais)
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:connexion');
    Route::post('code', [CodeSmsController::class, 'demander'])->middleware('throttle:code-sms');
    Route::post('code/verifier', [CodeSmsController::class, 'verifier'])->middleware('throttle:code-verif');
    Route::post('mot-de-passe-oublie', [MotDePasseController::class, 'oublie'])->middleware('throttle:code-sms');
    Route::post('mot-de-passe/reinitialiser', [MotDePasseController::class, 'reinitialiser'])->middleware('throttle:code-verif');
});

// ---- Routes protégées : jeton (mobile) ou cookie de session (web), compte actif, appareil non révoqué
Route::middleware(['auth:sanctum', 'compte'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [MoiController::class, 'show']);
    Route::patch('auth/me', [MoiController::class, 'update']);
    Route::put('auth/me/mot-de-passe', [MoiController::class, 'motDePasse']);

    Route::get('appareils', [AppareilController::class, 'index']);
    Route::post('appareils/fcm-token', [AppareilController::class, 'fcmToken']);
    Route::delete('appareils/{appareil}', [AppareilController::class, 'destroy']);

    // Les autres routes (producteurs, parcelles, distributions…) viendront ici,
    // avec Gate::authorize(...) et les Policies de app/Policies.
});
