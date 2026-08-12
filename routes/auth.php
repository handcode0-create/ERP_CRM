<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
|
| Ces routes gèrent l'authentification des utilisateurs (connexion, déconnexion,
| et optionnellement la récupération de mot de passe pour l'ERP).
|
*/

// Routes accessibles uniquement aux invités (non connectés)
Route::middleware('guest')->group(function () {
    
    // Connexion
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');

    /* 
    | Optionnel : Décommentez si vous souhaitez ajouter la réinitialisation de mot de passe par email
    | Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    | Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    | Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    | Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
    */
});

// Routes accessibles uniquement aux utilisateurs authentifiés
Route::middleware('auth')->group(function () {
    
    // Déconnexion
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    /* 
    | Optionnel : Confirmation de mot de passe sensible ou vérification d'email
    | Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    | Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store']);
    */
});