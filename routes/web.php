<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Livewire\ReservationManager;

/*
|--------------------------------------------------------------------------
| Web Routes - ERP Hôtel La Source d'Adzopé
|--------------------------------------------------------------------------
*/

// Redirection de la racine vers le login (ou dashboard si déjà authentifié)
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Routes d'authentification (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
});

// Routes protégées (Authentifiées de base)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Fallback Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Dashboards par Rôles
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('dashboard.admin');
    Route::get('/reception/dashboard', [DashboardController::class, 'index'])->name('dashboard.reception');
    Route::get('/accounting/dashboard', [DashboardController::class, 'index'])->name('dashboard.accounting');
    Route::get('/manager/dashboard', [DashboardController::class, 'index'])->name('dashboard.manager');
});

// Routes sécurisées et vérifiées (ERP & Livewire) synchronisées avec la Sidebar
Route::middleware(['auth', 'verified'])->prefix('admin')->group(function () {
    
    // Réservations (Composant Livewire)
    Route::get('/reservations', function () {
            return view('admin.reservations-index');
        })->name('reservations.index');
    // Planning / Calendrier
    Route::get('/planning', [App\Http\Controllers\Admin\PlanningController::class, 'index'])->name('planning.index');

    // ==========================================
    // 1. GESTION DES CHAMBRES & CONFIGURATION
    // ==========================================
    // Page "Chambres" : composant Livewire full-page (même pattern que Réservations),
    // le RoomController classique n'existe pas et n'est pas nécessaire ici.
    Route::get('/rooms', function () {
            return view('admin.rooms-index');
        })->name('rooms.index');
    Route::resource('room-types', App\Http\Controllers\Admin\RoomTypeController::class);
    Route::resource('room-prices', App\Http\Controllers\Admin\RoomPriceController::class);
    Route::resource('amenities', App\Http\Controllers\Admin\AmenityController::class);

    // ==========================================
    // 2. SÉJOURS & FRONT DESK (Check-in / Check-out)
    // ==========================================
    Route::resource('stays', App\Http\Controllers\Admin\StayController::class);
    Route::get('/check-in', [App\Http\Controllers\Admin\StayController::class, 'checkInIndex'])->name('check-in.index');
    Route::get('/check-out', [App\Http\Controllers\Admin\StayController::class, 'checkOutIndex'])->name('check-out.index');
    Route::post('stays/{stay}/extend', [App\Http\Controllers\Admin\StayController::class, 'extend'])->name('stays.extend');
    Route::post('stays/{stay}/checkout', [App\Http\Controllers\Admin\StayController::class, 'checkout'])->name('stays.checkout');
    Route::resource('card-keys', App\Http\Controllers\Admin\CardKeyController::class);

    // ==========================================
    // 3. GESTION DES CLIENTS (GUESTS)
    // ==========================================
    Route::resource('guests', App\Http\Controllers\Admin\GuestController::class)->names('guests');
    Route::resource('guest-documents', App\Http\Controllers\Admin\GuestDocumentController::class);

    // ==========================================
    // 4. RESTAURATION & BAR
    // ==========================================
    Route::get('/restaurant', [App\Http\Controllers\Admin\OrderController::class, 'index'])->name('restaurant.index');
    Route::resource('restaurant-tables', App\Http\Controllers\Admin\RestaurantTableController::class);
    Route::resource('menu-categories', App\Http\Controllers\Admin\MenuCategoryController::class);
    Route::resource('menu-items', App\Http\Controllers\Admin\MenuItemController::class);
    Route::resource('orders', App\Http\Controllers\Admin\OrderController::class);
    Route::patch('orders/{order}/status', [App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])->name('orders.status');

    // ==========================================
    // 5. HOUSEKEEPING & MAINTENANCE
    // ==========================================
    Route::resource('housekeeping-tasks', App\Http\Controllers\Admin\HousekeepingTaskController::class)->names('housekeeping');
    Route::resource('maintenance-requests', App\Http\Controllers\Admin\MaintenanceRequestController::class)->names('maintenance');

    // ==========================================
    // 6. FINANCES & COMPTABILITÉ
    // ==========================================
    Route::get('/billing', [App\Http\Controllers\Admin\InvoiceController::class, 'index'])->name('billing.index');
    Route::resource('invoices', App\Http\Controllers\Admin\InvoiceController::class);
    Route::get('invoices/{invoice}/pdf', [App\Http\Controllers\Admin\InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::resource('payments', App\Http\Controllers\Admin\PaymentController::class);
    Route::resource('expenses', App\Http\Controllers\Admin\ExpenseController::class)->names('expenses');
    Route::resource('expense-categories', App\Http\Controllers\Admin\ExpenseCategoryController::class);
    Route::resource('cash-registers', App\Http\Controllers\Admin\CashRegisterController::class);
    Route::post('cash-registers/{cashRegister}/open', [App\Http\Controllers\Admin\CashRegisterController::class, 'openRegister'])->name('cash-registers.open');
    Route::post('cash-registers/{cashRegister}/close', [App\Http\Controllers\Admin\CashRegisterController::class, 'closeRegister'])->name('cash-registers.close');
    Route::resource('currencies', App\Http\Controllers\Admin\CurrencyController::class);
    Route::resource('taxes', App\Http\Controllers\Admin\TaxController::class);
    Route::get('reports/daily-summaries', [App\Http\Controllers\Admin\DailySummaryController::class, 'index'])->name('reports.daily-summaries');
    Route::get('/reports', [App\Http\Controllers\Admin\DailySummaryController::class, 'index'])->name('reports.index');

    // ==========================================
    // 7. STOCK & ACHATS (INVENTORY)
    // ==========================================
    Route::get('/stocks', [App\Http\Controllers\Admin\ProductController::class, 'index'])->name('stocks.index');
    Route::resource('products', App\Http\Controllers\Admin\ProductController::class);
    Route::resource('unit-measures', App\Http\Controllers\Admin\UnitMeasureController::class);
    Route::resource('suppliers', App\Http\Controllers\Admin\SupplierController::class);
    Route::resource('purchase-orders', App\Http\Controllers\Admin\PurchaseOrderController::class);
    Route::get('stock-movements', [App\Http\Controllers\Admin\StockMovementController::class, 'index'])->name('stock-movements.index');

    // ==========================================
    // 8. PARAMÈTRES & ADMINISTRATION SYSTÈME
    // ==========================================
    Route::resource('users', App\Http\Controllers\Admin\UserController::class);
    Route::resource('roles', App\Http\Controllers\Admin\RoleController::class);
    Route::resource('permissions', App\Http\Controllers\Admin\PermissionController::class);
    Route::get('settings', [App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
    Route::get('audit-logs', [App\Http\Controllers\Admin\AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('system-alerts', [App\Http\Controllers\Admin\SystemAlertController::class, 'index'])->name('system-alerts.index');
    Route::patch('system-alerts/{systemAlert}/dismiss', [App\Http\Controllers\Admin\SystemAlertController::class, 'dismiss'])->name('system-alerts.dismiss');

});