<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CrateTypeController;
use App\Http\Controllers\Admin\DeliveryZoneController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CustomerDashboardController;
use App\Http\Controllers\Customer\ProductCatalogController;
use App\Http\Controllers\Customer\ScheduleExceptionController;
use App\Http\Controllers\Customer\ScheduleReminderController;
use App\Http\Controllers\Customer\WeeklyScheduleController;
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
    | Toegankelijk voor zakelijke klanten en systeembeheerders.
    |
    */

    Route::middleware('role:customer')->group(function () {


        // Dashboard voor zakelijke klanten
        Route::get('/customer', CustomerDashboardController::class)
            ->name('customer.dashboard');


        // Herinnering voor openingsuren en levervensters 24 uur uitstellen
        Route::post('/customer/schedule-reminder/snooze', [ScheduleReminderController::class, 'snooze'])
            ->name('customer.schedule-reminder.snooze');

        /*
        |--------------------------------------------------------------------------
        | Productcatalogus
        |--------------------------------------------------------------------------
        */

        // Productcatalogus voor zakelijke klanten
        Route::get('/customer/products', [ProductCatalogController::class, 'index'])
            ->name('customer.products.index');

        /*
        |--------------------------------------------------------------------------
        | Winkelmandje
        |--------------------------------------------------------------------------
        */

        // Winkelmandje bekijken
        Route::get('/customer/cart', [CartController::class, 'index'])
            ->name('customer.cart.index');

        // Producten toevoegen aan het winkelmandje
        Route::post('/customer/cart', [CartController::class, 'store'])
            ->name('customer.cart.store');

        // Aantal bakken aanpassen
        Route::patch('/customer/cart/{product}', [CartController::class, 'update'])
            ->whereNumber('product')
            ->name('customer.cart.update');

        // Product verwijderen uit het winkelmandje
        Route::delete('/customer/cart/{product}', [CartController::class, 'destroy'])
            ->whereNumber('product')
            ->name('customer.cart.destroy');

        /*
        |--------------------------------------------------------------------------
        | Openingsuren en levervensters
        |--------------------------------------------------------------------------
        |
        | Zakelijke klanten kunnen hun eigen openingsuren en
        | toegestane levervensters raadplegen en aanpassen.
        |
        | De controller controleert welke zakelijke klant
        | aan de aangemelde gebruiker gekoppeld is.
        |
        */

        // Openingsuren en levervensters bekijken en bewerken
        Route::get('/customer/weekly-schedule', [WeeklyScheduleController::class, 'edit'])
            ->name('customer.weekly-schedule.edit');

        // Openingsuren en levervensters opslaan
        Route::put('/customer/weekly-schedule', [WeeklyScheduleController::class, 'update'])
            ->name('customer.weekly-schedule.update');

        /*
        |--------------------------------------------------------------------------
        | Uitzonderlijke openingsuren en sluitingsdagen
        |--------------------------------------------------------------------------
        |
        | Zakelijke klanten kunnen uitzonderingen op hun gewone
        | weekplanning beheren.
        |
        | Voorbeelden:
        | - Jaarlijkse vakantie
        | - Feestdagen
        | - Uitzonderlijke sluitingsdagen
        | - Afwijkende openingsuren
        | - Afwijkende levervensters
        |
        | De controller controleert of de uitzonderingen
        | bij de aangemelde zakelijke klant horen.
        |
        */

        // Uitzonderingen en sluitingsdagen bekijken
        Route::get(
            '/customer/schedule-exceptions',
            [ScheduleExceptionController::class, 'index']
        )->name('customer.schedule-exceptions.index');

        // Nieuwe uitzondering of vakantieperiode opslaan
        Route::post(
            '/customer/schedule-exceptions',
            [ScheduleExceptionController::class, 'store']
        )->name('customer.schedule-exceptions.store');

        // Bestaande uitzondering verwijderen
        Route::delete(
            '/customer/schedule-exceptions/{scheduleException}',
            [ScheduleExceptionController::class, 'destroy']
        )
            ->whereNumber('scheduleException')
            ->name('customer.schedule-exceptions.destroy');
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

        /*
        |--------------------------------------------------------------------------
        | Beheerdersdashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/admin', function () {
            return Inertia::render('admin/dashboard');
        })->name('admin.dashboard');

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

        /*
        |--------------------------------------------------------------------------
        | Leverzonebeheer
        |--------------------------------------------------------------------------
        |
        | Leverzones aanmaken, raadplegen, bewerken en verwijderen.
        | Zakelijke klanten kunnen aan meerdere leverzones
        | gekoppeld worden.
        |
        | Leverzones met bestaande levermomenten kunnen niet
        | verwijderd worden.
        |
        | Uitsluitend toegankelijk voor beheerders en
        | systeembeheerders.
        |
        */

        Route::resource('admin/delivery-zones', DeliveryZoneController::class)
            ->except(['show'])
            ->parameters([
                'delivery-zones' => 'deliveryZone',
            ])
            ->whereNumber('deliveryZone')
            ->names([
                'index' => 'admin.delivery-zones.index',
                'create' => 'admin.delivery-zones.create',
                'store' => 'admin.delivery-zones.store',
                'edit' => 'admin.delivery-zones.edit',
                'update' => 'admin.delivery-zones.update',
                'destroy' => 'admin.delivery-zones.destroy',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Productbeheer
        |--------------------------------------------------------------------------
        |
        | Producten raadplegen, registreren en bewerken.
        | Uitsluitend toegankelijk voor beheerders en systeembeheerders.
        |
        */

        // Productoverzicht
        Route::get('/admin/products', [ProductController::class, 'index'])
            ->name('admin.products.index');

        // Productvolgorde opslaan via drag-and-drop
        Route::put('/admin/products/reorder', [ProductController::class, 'updateOrder'])
            ->name('admin.products.reorder');

        // SKU-preview en controle op bestaande productcodes
        Route::get('/admin/products/sku-preview', [ProductController::class, 'previewSku'])
            ->name('admin.products.sku-preview');

        // Formulier voor nieuw product
        Route::get('/admin/products/create', [ProductController::class, 'create'])
            ->name('admin.products.create');

        // Nieuw product opslaan
        Route::post('/admin/products', [ProductController::class, 'store'])
            ->name('admin.products.store');

        // Formulier voor bestaand product
        Route::get('/admin/products/{product}/edit', [ProductController::class, 'edit'])
            ->whereNumber('product')
            ->name('admin.products.edit');

        // Bestaand product bijwerken
        Route::put('/admin/products/{product}', [ProductController::class, 'update'])
            ->whereNumber('product')
            ->name('admin.products.update');

        /*
        |--------------------------------------------------------------------------
        | Productcategoriebeheer
        |--------------------------------------------------------------------------
        |
        | Productcategorieën raadplegen, aanmaken en bewerken.
        | Categorieën kunnen gedeactiveerd worden zonder
        | bestaande producten te verwijderen.
        |
        */

        // Overzicht van productcategorieën
        Route::get('/admin/product-categories', [ProductCategoryController::class, 'index'])
            ->name('admin.product-categories.index');

        // Formulier voor nieuwe productcategorie
        Route::get('/admin/product-categories/create', [ProductCategoryController::class, 'create'])
            ->name('admin.product-categories.create');

        // Nieuwe productcategorie opslaan
        Route::post('/admin/product-categories', [ProductCategoryController::class, 'store'])
            ->name('admin.product-categories.store');

        // Formulier voor bestaande productcategorie
        Route::get('/admin/product-categories/{productCategory}/edit', [ProductCategoryController::class, 'edit'])
            ->whereNumber('productCategory')
            ->name('admin.product-categories.edit');

        // Bestaande productcategorie bijwerken
        Route::put('/admin/product-categories/{productCategory}', [ProductCategoryController::class, 'update'])
            ->whereNumber('productCategory')
            ->name('admin.product-categories.update');

        /*
        |--------------------------------------------------------------------------
        | Voorraadbeheer
        |--------------------------------------------------------------------------
        |
        | Fysieke voorraad raadplegen, wijzigen en corrigeren.
        | Minimumvoorraden instellen en voorraadbewegingen bekijken.
        |
        | Uitsluitend toegankelijk voor beheerders en systeembeheerders.
        |
        */

        // Voorraadoverzicht
        Route::get('/admin/stock', [StockController::class, 'index'])
            ->name('admin.stock.index');

        // Voorraaddetails en historiek van een product
        Route::get('/admin/stock/{product}', [StockController::class, 'show'])
            ->whereNumber('product')
            ->name('admin.stock.show');

        // Fysieke voorraad toevoegen, verminderen of corrigeren
        Route::patch('/admin/stock/{product}', [StockController::class, 'update'])
            ->whereNumber('product')
            ->name('admin.stock.update');

        // Minimumvoorraad van een product aanpassen
        Route::patch('/admin/stock/{product}/minimum', [StockController::class, 'updateMinimum'])
            ->whereNumber('product')
            ->name('admin.stock.minimum.update');

        /*
        |--------------------------------------------------------------------------
        | Baktypesbeheer
        |--------------------------------------------------------------------------
        |
        | Beheerders en systeembeheerders kunnen baktypes
        | toevoegen, bewerken, activeren, deactiveren en verwijderen.
        |
        | Baktypes die aan producten gekoppeld zijn, kunnen
        | niet verwijderd worden.
        |
        */

        // Overzicht van alle baktypes
        Route::get('/admin/crate-types', [CrateTypeController::class, 'index'])
            ->name('admin.crate-types.index');

        // Formulier voor een nieuw baktype
        Route::get('/admin/crate-types/create', [CrateTypeController::class, 'create'])
            ->name('admin.crate-types.create');

        // Nieuw baktype opslaan
        Route::post('/admin/crate-types', [CrateTypeController::class, 'store'])
            ->name('admin.crate-types.store');

        // Formulier voor een bestaand baktype
        Route::get('/admin/crate-types/{crateType}/edit', [CrateTypeController::class, 'edit'])
            ->whereNumber('crateType')
            ->name('admin.crate-types.edit');

        // Bestaand baktype bijwerken
        Route::put('/admin/crate-types/{crateType}', [CrateTypeController::class, 'update'])
            ->whereNumber('crateType')
            ->name('admin.crate-types.update');

        // Baktype verwijderen als het niet in gebruik is
        Route::delete('/admin/crate-types/{crateType}', [CrateTypeController::class, 'destroy'])
            ->whereNumber('crateType')
            ->name('admin.crate-types.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Chauffeursportaal
    |--------------------------------------------------------------------------
    |
    | Uitsluitend toegankelijk voor chauffeurs en systeembeheerders.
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
