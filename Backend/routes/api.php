<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\CommandeController;
use App\Http\Controllers\Api\CommandeFournisseurController;
use App\Http\Controllers\Api\FactureController;
use App\Http\Controllers\Api\FournisseurController;
use App\Http\Controllers\Api\LigneCommandeController;
use App\Http\Controllers\Api\LotController;
use App\Http\Controllers\Api\MonCompteController;
use App\Http\Controllers\Api\MouvementController;
use App\Http\Controllers\Api\OrdonnanceController;
use App\Http\Controllers\Api\PersonnelController;
use App\Http\Controllers\Api\PreparationController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\StockFaibleController;
use App\Http\Controllers\Api\SystemeController;
use Illuminate\Support\Facades\Route;

/*
| Routes de l'API PharmaGest, toutes préfixées par /api/v1 (bootstrap/app.php).
| Organisation (cahier des charges §7.12) : routes publiques, puis groupe
| auth:sanctum + compte.actif, puis un sous-groupe par rôle (droits du §7.9).
*/

// Publique : connexion, limitée à 5 tentatives par minute et par adresse IP.
Route::post('auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('auth.login');

// Protégées : jeton Sanctum valide et compte actif.
Route::middleware(['auth:sanctum', 'compte.actif'])->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');

    // Tout le personnel : son propre compte (RG85 à RG87).
    Route::controller(MonCompteController::class)->prefix('mon-compte')->name('mon-compte.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::put('mot-de-passe', 'changerMotDePasse')->name('mot-de-passe');
    });

    // Administrateur : comptes de tout le personnel (jamais supprimés).
    Route::middleware('role:ADMINISTRATEUR')->group(function () {
        Route::apiResource('personnel', PersonnelController::class)
            ->except('destroy')
            ->parameters(['personnel' => 'personnel']);
        Route::controller(PersonnelController::class)->prefix('personnel/{personnel}')->name('personnel.')->group(function () {
            Route::patch('activer', 'activer')->name('activer');
            Route::patch('desactiver', 'desactiver')->name('desactiver');
            Route::put('mot-de-passe', 'reinitialiserMotDePasse')->name('mot-de-passe');
        });

        // Consultation des informations du système (RG65, RG67, §7.9), lecture seule.
        Route::controller(SystemeController::class)->prefix('systeme')->name('systeme.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('comptes', 'comptes')->name('comptes');
            Route::get('sessions', 'sessions')->name('sessions');
            Route::get('commandes', 'commandes')->name('commandes');
        });
    });

    // Gestionnaire et pharmacien : lecture du catalogue et des fournisseurs.
    Route::middleware('role:GESTIONNAIRE,PHARMACIEN')->group(function () {
        Route::apiResource('categories', CategorieController::class)->only(['index', 'show'])->parameters(['categories' => 'categorie']);
        Route::apiResource('produits', ProduitController::class)->only(['index', 'show']);
        Route::apiResource('fournisseurs', FournisseurController::class)->only(['index', 'show']);
    });

    // Gestionnaire de stock : catalogue, fournisseurs, approvisionnement, lots, mouvements.
    Route::middleware('role:GESTIONNAIRE')->group(function () {
        Route::apiResource('categories', CategorieController::class)->except(['index', 'show'])->parameters(['categories' => 'categorie']);
        Route::apiResource('produits', ProduitController::class)->except(['index', 'show']);
        Route::apiResource('fournisseurs', FournisseurController::class)->except(['index', 'show']);

        Route::apiResource('commandes-fournisseurs', CommandeFournisseurController::class)
            ->only(['index', 'show', 'store'])
            ->parameters(['commandes-fournisseurs' => 'commandeFournisseur']);
        Route::patch('commandes-fournisseurs/{commandeFournisseur}/annuler', [CommandeFournisseurController::class, 'annuler'])
            ->name('commandes-fournisseurs.annuler');

        Route::apiResource('lots', LotController::class)->only(['index', 'show', 'store']);
        Route::apiResource('mouvements', MouvementController::class)->only(['index', 'show', 'store']);

        Route::get('stock/faible', [StockFaibleController::class, 'index'])->name('stock.faible');
        Route::get('stock/peremptions', [StockFaibleController::class, 'peremptions'])->name('stock.peremptions');
    });

    // Administrateur, pharmacien et préparateur : consultation des commandes.
    Route::middleware('role:ADMINISTRATEUR,PHARMACIEN,PREPARATEUR')->group(function () {
        Route::apiResource('commandes', CommandeController::class)->only(['index', 'show']);
    });

    // Pharmacien : clients, ordonnances, ventes, factures, remise.
    Route::middleware('role:PHARMACIEN')->group(function () {
        Route::apiResource('clients', ClientController::class)->except('destroy');

        Route::apiResource('ordonnances', OrdonnanceController::class)->only(['index', 'show', 'store']);
        Route::patch('ordonnances/{ordonnance}/verifier', [OrdonnanceController::class, 'verifier'])->name('ordonnances.verifier');

        Route::post('commandes', [CommandeController::class, 'store'])->name('commandes.store');
        Route::controller(CommandeController::class)->prefix('commandes/{commande}')->name('commandes.')->group(function () {
            Route::patch('ordonnance', 'rattacherOrdonnance')->name('ordonnance');
            Route::patch('valider', 'valider')->name('valider');
            Route::patch('annuler', 'annuler')->name('annuler');
            Route::patch('remettre', 'remettre')->name('remettre');
        });

        Route::controller(LigneCommandeController::class)->prefix('commandes/{commande}/lignes')->name('commandes.lignes.')->group(function () {
            Route::post('/', 'store')->name('store');
            Route::put('{produit}', 'update')->name('update');
            Route::delete('{produit}', 'destroy')->name('destroy');
        });

        Route::apiResource('factures', FactureController::class)->only(['index', 'show', 'store']);
        Route::patch('factures/{facture}/payer', [FactureController::class, 'payer'])->name('factures.payer');
    });

    // Préparateur : préparation des commandes validées.
    Route::middleware('role:PREPARATEUR')->group(function () {
        Route::get('preparations', [PreparationController::class, 'index'])->name('preparations.index');
        Route::post('commandes/{commande}/preparations', [PreparationController::class, 'store'])->name('preparations.store');
    });
});
