<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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
| Alle onderstaande routes vereisen authenticatie en
| een geverifieerd e-mailadres.
|
*/

Route::middleware(['auth', 'verified'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Centrale dashboardroutering
    |--------------------------------------------------------------------------
    |
    | Stuurt gebruikers automatisch door naar het dashboard
    | dat overeenkomt met hun toegewezen gebruikersrol.
    |
    */

    Route::get('/dashboard', DashboardController::class)
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Klantenportaal
    |--------------------------------------------------------------------------
    |
    | Uitsluitend toegankelijk voor zakelijke klanten.
    |
    */

    Route::middleware('role:customer')->group(function () {

        Route::get('/customer', function () {
            return Inertia::render('customer/dashboard');
        })->name('customer.dashboard');

    });

    /*
    |--------------------------------------------------------------------------
    | Beheerdersportaal
    |--------------------------------------------------------------------------
    |
    | Toegankelijk voor beheerders en systeembeheerders.
    | Hier worden bestellingen, producten, klanten en
    | leveringen beheerd.
    |
    */

    Route::middleware('role:admin,system_admin')->group(function () {

        // Beheerdersdashboard
        Route::get('/admin', function () {
            return Inertia::render('admin/dashboard');
        })->name('admin.dashboard');

        /*
        |--------------------------------------------------------------------------
        | Klantenbeheer
        |--------------------------------------------------------------------------
        |
        | Zakelijke klanten raadplegen en registreren.
        | Uitsluitend voor beheerders en systeembeheerders.
        |
        */


        /*
        |--------------------------------------------------------------------------
        | Klantenbeheer
        |--------------------------------------------------------------------------
        |
        | Zakelijke klanten raadplegen, registreren en bewerken.
        | Uitsluitend voor beheerders en systeembeheerders.
        |
        */

        // Klantenoverzicht
        Route::get('/admin/customers', [CustomerController::class, 'index'])
            ->name('admin.customers.index');

        // Formulier voor nieuwe zakelijke klanten
        Route::get('/admin/customers/create', [CustomerController::class, 'create'])
            ->name('admin.customers.create');

        // Nieuwe zakelijke klant opslaan
        Route::post('/admin/customers', [CustomerController::class, 'store'])
            ->name('admin.customers.store');

        // Formulier voor bestaande zakelijke klanten
        Route::get('/admin/customers/{customer}/edit', [CustomerController::class, 'edit'])
            ->whereNumber('customer')
            ->name('admin.customers.edit');

        // Bestaande zakelijke klant bijwerken
        Route::put('/admin/customers/{customer}', [CustomerController::class, 'update'])
            ->whereNumber('customer')
            ->name('admin.customers.update');
    });

    /*
    |--------------------------------------------------------------------------
    | Chauffeursportaal
    |--------------------------------------------------------------------------
    |
    | Uitsluitend toegankelijk voor chauffeurs.
    | Hier worden leverroutes, laadlijsten en
    | leverstatussen geraadpleegd.
    |
    */

    Route::middleware('role:driver')->group(function () {

        Route::get('/driver', function () {
            return Inertia::render('driver/dashboard');
        })->name('driver.dashboard');

    });

    /*
    |--------------------------------------------------------------------------
    | Systeembeheer
    |--------------------------------------------------------------------------
    |
    | Uitsluitend toegankelijk voor systeembeheerders.
    | Hier worden gebruikers, rollen en technische
    | platforminstellingen beheerd.
    |
    */

    Route::middleware('role:system_admin')->group(function () {

        Route::get('/system', function () {
            return Inertia::render('system/dashboard');
        })->name('system.dashboard');

    });

});

/*
|--------------------------------------------------------------------------
| Gebruikersinstellingen
|--------------------------------------------------------------------------
|
| Bestaande routes voor profiel, wachtwoord, beveiliging
| en tweefactorauthenticatie.
|
*/

require __DIR__ . '/settings.php';
