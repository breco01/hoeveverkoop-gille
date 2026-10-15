<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publieke routes
|--------------------------------------------------------------------------
|
| Deze pagina's zijn toegankelijk zonder aanmelding.
|
*/

Route::inertia('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Algemene routes voor aangemelde gebruikers
|--------------------------------------------------------------------------
|
| Gebruikers moeten aangemeld zijn en hun e-mailadres
| geverifieerd hebben.
|
*/

Route::middleware(['auth', 'verified'])->group(function () {

    Route::inertia('/dashboard', 'dashboard')
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Klantenportaal
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:customer')->group(function () {

        Route::get('/customer', function () {
            return 'Klantenportaal';
        })->name('customer.dashboard');

    });

    /*
    |--------------------------------------------------------------------------
    | Beheerdersportaal
    |--------------------------------------------------------------------------
    |
    | Toegankelijk voor beheerders en systeembeheerders.
    |
    */

    Route::middleware('role:admin,system_admin')->group(function () {

        Route::get('/admin', function () {
            return 'Beheerdersportaal';
        })->name('admin.dashboard');

    });

    /*
    |--------------------------------------------------------------------------
    | Chauffeursportaal
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:driver')->group(function () {

        Route::get('/driver', function () {
            return 'Chauffeursportaal';
        })->name('driver.dashboard');

    });

    /*
    |--------------------------------------------------------------------------
    | Systeembeheer
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:system_admin')->group(function () {

        Route::get('/system', function () {
            return 'Systeembeheer';
        })->name('system.dashboard');

    });

});

/*
|--------------------------------------------------------------------------
| Gebruikersinstellingen
|--------------------------------------------------------------------------
|
| Bestaande routes voor profiel, wachtwoord, beveiliging en 2FA.
|
*/

require __DIR__ . '/settings.php';
