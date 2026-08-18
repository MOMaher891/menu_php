<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LocalizationController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\CustomerMenuController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\OfferController;
use App\Http\Controllers\Admin\CustomerCRMController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\SupplierPurchaseController;
use App\Http\Controllers\Admin\TableManagementController;
use App\Http\Controllers\Admin\POSController;
use App\Http\Controllers\Admin\KitchenController;
use App\Http\Controllers\Admin\ShiftExpenseController;
use App\Http\Controllers\Admin\UserController;

// Language Toggle Route
Route::get('lang/{locale}', [LocalizationController::class, 'switchLang'])->name('lang.switch');

// Customer QR Menu Frontend & Public Ordering Routes
Route::get('/', [CustomerMenuController::class, 'index'])->name('menu.index');
Route::post('menu/order', [CustomerMenuController::class, 'submitOrder'])->name('menu.order.submit');
Route::get('order-status/{token}', [CustomerMenuController::class, 'trackOrder'])->name('menu.order.status');
Route::get('order-status-data/{token}', [CustomerMenuController::class, 'getOrderStatusData'])->name('menu.order.status_data');
Route::post('order/{order}/feedback', [CustomerMenuController::class, 'submitFeedback'])->name('menu.order.feedback');

// Customer Passwordless Login & Orders History
Route::post('customer/login-phone', [CustomerMenuController::class, 'loginWithPhone'])->name('customer.login_phone');
Route::get('customer/orders', [CustomerMenuController::class, 'myOrders'])->name('customer.orders');
Route::post('customer/logout', [CustomerMenuController::class, 'logoutCustomer'])->name('customer.logout');

// Admin Authentication Routes
Route::get('admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('admin/login', [AuthController::class, 'login']);
Route::post('admin/logout', [AuthController::class, 'logout'])->name('admin.logout');

// Admin Panel Routes (Protected by AdminMiddleware)
Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    // Resource Controllers for Categories, Items, Offers
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('items', ItemController::class)->except(['show']);
    Route::resource('offers', OfferController::class)->except(['show']);

    // QR Code Route
    Route::get('qr-code', [App\Http\Controllers\Admin\QrCodeController::class, 'index'])->name('qr-code.index');

    // CRM Routes
    Route::get('crm', [CustomerCRMController::class, 'index'])->name('crm.index');
    Route::get('crm/search', [CustomerCRMController::class, 'searchByPhone'])->name('crm.search');
    Route::get('crm/customer/{customer}', [CustomerCRMController::class, 'show'])->name('crm.customer');
    Route::get('crm/customers/{customer}', [CustomerCRMController::class, 'show'])->name('crm.show');

    // 📦 Inventory & Raw Materials Routes
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('inventory/raw-materials', [InventoryController::class, 'storeRawMaterial'])->name('inventory.raw-materials.store');
    Route::put('inventory/raw-materials/{rawMaterial}', [InventoryController::class, 'updateRawMaterial'])->name('inventory.raw-materials.update');
    Route::delete('inventory/raw-materials/{rawMaterial}', [InventoryController::class, 'destroyRawMaterial'])->name('inventory.raw-materials.destroy');
    Route::post('inventory/recipes', [InventoryController::class, 'storeRecipe'])->name('inventory.recipes.store');
    Route::delete('inventory/recipes/{recipe}', [InventoryController::class, 'destroyRecipe'])->name('inventory.recipes.destroy');
    Route::post('inventory/adjustments', [InventoryController::class, 'storeAdjustment'])->name('inventory.adjustments.store');

    // 🚚 Suppliers & Purchases Routes
    Route::get('suppliers', [SupplierPurchaseController::class, 'index'])->name('suppliers.index');
    Route::post('suppliers', [SupplierPurchaseController::class, 'storeSupplier'])->name('suppliers.store');
    Route::put('suppliers/{supplier}', [SupplierPurchaseController::class, 'updateSupplier'])->name('suppliers.update');
    Route::delete('suppliers/{supplier}', [SupplierPurchaseController::class, 'destroySupplier'])->name('suppliers.destroy');
    Route::post('purchases', [SupplierPurchaseController::class, 'storePurchase'])->name('purchases.store');

    // 🍽️ Table Management Routes
    Route::get('tables', [TableManagementController::class, 'index'])->name('tables.index');
    Route::post('floors', [TableManagementController::class, 'storeFloor'])->name('floors.store');
    Route::post('tables', [TableManagementController::class, 'storeTable'])->name('tables.store');
    Route::post('tables/{table}/status', [TableManagementController::class, 'updateTableStatus'])->name('tables.status');
    Route::delete('tables/{table}', [TableManagementController::class, 'destroyTable'])->name('tables.destroy');

    // 💻 POS & Cashier Routes
    Route::get('pos', [POSController::class, 'index'])->name('pos.index');
    Route::post('pos/order', [POSController::class, 'submitOrder'])->name('pos.order');

    // 👨‍🍳 Kitchen Display System (KDS) Routes
    Route::get('kitchen', [KitchenController::class, 'index'])->name('kitchen.index');
    Route::post('kitchen/orders/{order}/status', [KitchenController::class, 'updateStatus'])->name('kitchen.status');

    // 💵 Shifts & Expenses Routes
    Route::get('shifts', [ShiftExpenseController::class, 'index'])->name('shifts.index');
    Route::post('shifts/open', [ShiftExpenseController::class, 'openShift'])->name('shifts.open');
    Route::post('shifts/{shift}/close', [ShiftExpenseController::class, 'closeShift'])->name('shifts.close');
    Route::post('expenses', [ShiftExpenseController::class, 'storeExpense'])->name('expenses.store');

    // 👥 Staff & Roles Management Routes
    Route::resource('users', UserController::class)->except(['show', 'create', 'edit']);

    // 📊 Financial Reports Routes
    Route::get('reports', [App\Http\Controllers\Admin\ManagerReportController::class, 'index'])->name('reports.index');
    Route::post('reports/refund', [App\Http\Controllers\Admin\ManagerReportController::class, 'refundOrder'])->name('reports.refund');
    Route::post('reports/void', [App\Http\Controllers\Admin\ManagerReportController::class, 'voidOrderOrItem'])->name('reports.void');
    Route::post('reports/waste', [App\Http\Controllers\Admin\ManagerReportController::class, 'storeWaste'])->name('reports.waste');
    Route::post('reports/expenses/categories', [App\Http\Controllers\Admin\ManagerReportController::class, 'storeExpenseCategory'])->name('reports.expenses.categories.store');
    Route::delete('reports/expenses/categories/{category}', [App\Http\Controllers\Admin\ManagerReportController::class, 'destroyExpenseCategory'])->name('reports.expenses.categories.destroy');
    Route::get('reports/supplier-statement/{supplier}', [App\Http\Controllers\Admin\ManagerReportController::class, 'supplierStatement'])->name('reports.supplier_statement');

    // Settings Routes
    Route::get('settings', [App\Http\Controllers\Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::post('settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
});
