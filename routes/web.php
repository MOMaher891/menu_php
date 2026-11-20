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
use App\Http\Controllers\Admin\PosSyncController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\KitchenController;
use App\Http\Controllers\Admin\ShiftExpenseController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\NotificationController;

// Language Toggle Route
Route::get('lang/{locale}', [LocalizationController::class, 'switchLang'])->name('lang.switch');

// Customer QR Menu Frontend & Public Ordering Routes
Route::get('/', [CustomerMenuController::class, 'index'])->name('menu.index');
Route::get('/menu', [CustomerMenuController::class, 'index'])->name('customer.menu');
Route::post('menu/order', [CustomerMenuController::class, 'submitOrder'])->name('menu.order.submit');
Route::get('order-status/{token}', [CustomerMenuController::class, 'trackOrder'])->name('menu.order.status');
Route::get('order-status-data/{token}', [CustomerMenuController::class, 'getOrderStatusData'])->name('menu.order.status_data');
Route::post('order/{order}/feedback', [CustomerMenuController::class, 'submitFeedback'])->name('menu.order.feedback');
Route::post('menu/call-staff', [CustomerMenuController::class, 'callStaff'])->name('customer.call_staff');

// Customer Passwordless Login & Orders History
Route::post('customer/login-phone', [CustomerMenuController::class, 'loginWithPhone'])->name('customer.login_phone');
Route::get('customer/orders', [CustomerMenuController::class, 'myOrders'])->name('customer.orders');
Route::post('customer/logout', [CustomerMenuController::class, 'logoutCustomer'])->name('customer.logout');

// Admin Authentication Routes
Route::get('admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('admin/login', [AuthController::class, 'login']);
Route::post('admin/logout', [AuthController::class, 'logout'])->name('admin.logout');
Route::post('pos/sync', [PosSyncController::class, 'sync'])->middleware(['admin', 'check_permission:pos.create_order']);

// Admin Panel Routes (Protected by AdminMiddleware)
Route::middleware(['admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    // Resource Controllers for Categories, Items, Offers (mapped to split permissions)
    Route::resource('categories', CategoryController::class)->except(['show'])->middleware('check_permission:menu.categories');
    Route::resource('items', ItemController::class)->except(['show'])->middleware('check_permission:menu.items');
    Route::resource('offers', OfferController::class)->except(['show'])->middleware('check_permission:menu.offers');

    // QR Code Route (mapped to menu.qr_manage)
    Route::get('qr-code', [App\Http\Controllers\Admin\QrCodeController::class, 'index'])->name('qr-code.index')->middleware('check_permission:menu.qr_manage');

    // CRM Routes
    Route::get('crm', [CustomerCRMController::class, 'index'])->name('crm.index')->middleware('check_permission:crm.view');
    Route::get('crm/search', [CustomerCRMController::class, 'searchByPhone'])->name('crm.search')->middleware('check_permission:crm.view');
    Route::get('crm/customer/{customer}', [CustomerCRMController::class, 'show'])->name('crm.customer')->middleware('check_permission:crm.view');
    Route::get('crm/customers/{customer}', [CustomerCRMController::class, 'show'])->name('crm.show')->middleware('check_permission:crm.view');

    // 📦 Inventory & Raw Materials Routes
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index')->middleware('check_permission:inventory.view');
    Route::post('inventory/raw-materials', [InventoryController::class, 'storeRawMaterial'])->name('inventory.raw-materials.store')->middleware('check_permission:inventory.manage_raw');
    Route::put('inventory/raw-materials/{rawMaterial}', [InventoryController::class, 'updateRawMaterial'])->name('inventory.raw-materials.update')->middleware('check_permission:inventory.manage_raw');
    Route::delete('inventory/raw-materials/{rawMaterial}', [InventoryController::class, 'destroyRawMaterial'])->name('inventory.raw-materials.destroy')->middleware('check_permission:inventory.manage_raw');
    Route::post('inventory/recipes', [InventoryController::class, 'storeRecipe'])->name('inventory.recipes.store')->middleware('check_permission:inventory.recipes');
    Route::delete('inventory/recipes/{recipe}', [InventoryController::class, 'destroyRecipe'])->name('inventory.recipes.destroy')->middleware('check_permission:inventory.recipes');
    Route::post('inventory/adjustments', [InventoryController::class, 'storeAdjustment'])->name('inventory.adjustments.store')->middleware('check_permission:inventory.manage_raw');

    // 🚚 Suppliers & Purchases Routes
    Route::get('suppliers', [SupplierPurchaseController::class, 'index'])->name('suppliers.index')->middleware('check_permission:suppliers.view');
    Route::post('suppliers', [SupplierPurchaseController::class, 'storeSupplier'])->name('suppliers.store')->middleware('check_permission:suppliers.purchases');
    Route::put('suppliers/{supplier}', [SupplierPurchaseController::class, 'updateSupplier'])->name('suppliers.update')->middleware('check_permission:suppliers.purchases');
    Route::delete('suppliers/{supplier}', [SupplierPurchaseController::class, 'destroySupplier'])->name('suppliers.destroy')->middleware('check_permission:suppliers.purchases');
    Route::post('purchases', [SupplierPurchaseController::class, 'storePurchase'])->name('purchases.store')->middleware('check_permission:suppliers.purchases');

    // 🍽️ Table Management Routes
    Route::get('tables', [TableManagementController::class, 'index'])->name('tables.index')->middleware('check_permission:tables.view');
    Route::get('tables/active-calls', [TableManagementController::class, 'activeCalls'])->name('tables.active_calls');
    Route::post('tables/{table}/dismiss-call', [TableManagementController::class, 'dismissCall'])->name('tables.dismiss_call');
    Route::post('floors', [TableManagementController::class, 'storeFloor'])->name('floors.store')->middleware('check_permission:tables.manage');
    Route::post('tables', [TableManagementController::class, 'storeTable'])->name('tables.store')->middleware('check_permission:tables.manage');
    Route::post('tables/{table}/status', [TableManagementController::class, 'updateTableStatus'])->name('tables.status')->middleware('check_permission:tables.manage');
    Route::delete('tables/{table}', [TableManagementController::class, 'destroyTable'])->name('tables.destroy')->middleware('check_permission:tables.manage');

    // 🔔 Real-time Notifications Hub Feed
    Route::get('notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');

    // 💻 POS & Cashier Routes
    Route::get('pos', [POSController::class, 'index'])->name('pos.index')->middleware('check_permission:pos.view');
    Route::post('pos/order', [POSController::class, 'submitOrder'])->name('pos.order')->middleware('check_permission:pos.create_order');
    Route::post('pos/sync', [PosSyncController::class, 'sync'])->name('pos.sync')->middleware('check_permission:pos.create_order');

    // 🛍️ Orders Management & Historical Receipts
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index')->middleware('check_permission:pos.view');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show')->middleware('check_permission:pos.view');
    Route::post('orders/{order}/delivery-fee', [OrderController::class, 'updateDeliveryFee'])->name('orders.delivery_fee')->middleware('check_permission:pos.view');
    Route::get('orders/{order}/receipt-data', [OrderController::class, 'receiptData'])->name('orders.receipt_data')->middleware('check_permission:pos.view');

    // 👨‍🍳 Kitchen Display System (KDS) Routes
    Route::get('kitchen', [KitchenController::class, 'index'])->name('kitchen.index')->middleware('check_permission:kitchen.view');
    Route::post('kitchen/orders/{order}/status', [KitchenController::class, 'updateStatus'])->name('kitchen.status')->middleware('check_permission:kitchen.update_status');
    Route::post('kitchen/orders/{order}/delivery-fee', [KitchenController::class, 'updateDeliveryFee'])->name('kitchen.orders.delivery_fee')->middleware('check_permission:kitchen.update_status');
    Route::put('kitchen/orders/{order}', [KitchenController::class, 'updateOrder'])->name('kitchen.orders.update')->middleware('check_permission:kitchen.update_status');
    Route::delete('kitchen/orders/{order}', [KitchenController::class, 'destroy'])->name('kitchen.orders.destroy')->middleware('check_permission:kitchen.update_status');
    Route::get('kitchen/orders/{order}/receipt-data', [KitchenController::class, 'receiptData'])->name('kitchen.orders.receipt_data')->middleware('check_permission:kitchen.view');

    // 💵 Shifts & Expenses Routes
    Route::get('shifts', [ShiftExpenseController::class, 'index'])->name('shifts.index')->middleware('check_permission:shifts.view_reports');
    Route::post('shifts/open', [ShiftExpenseController::class, 'openShift'])->name('shifts.open')->middleware('check_permission:shifts.open_close');
    Route::post('shifts/{shift}/close', [ShiftExpenseController::class, 'closeShift'])->name('shifts.close')->middleware('check_permission:shifts.open_close');
    Route::post('expenses', [ShiftExpenseController::class, 'storeExpense'])->name('expenses.store')->middleware('check_permission:shifts.expenses');

    // 👥 Staff & Roles Management Routes
    Route::resource('users', UserController::class)->except(['show', 'create', 'edit'])->middleware('check_permission:users.manage');
    Route::post('roles/{role}/permissions', [UserController::class, 'updateRolePermissions'])->name('roles.permissions.update')->middleware('check_permission:roles.manage');
    Route::post('users/{user}/permissions', [UserController::class, 'updateUserPermissions'])->name('users.permissions.update')->middleware('check_permission:roles.manage');

    // 📊 Financial Reports Routes
    Route::get('reports', [App\Http\Controllers\Admin\ManagerReportController::class, 'index'])->name('reports.index')->middleware('check_permission:reports.financial_view');
    Route::post('reports/refund', [App\Http\Controllers\Admin\ManagerReportController::class, 'refundOrder'])->name('reports.refund')->middleware('check_permission:pos.refund');
    Route::post('reports/void', [App\Http\Controllers\Admin\ManagerReportController::class, 'voidOrderOrItem'])->name('reports.void')->middleware('check_permission:pos.cancel_order');
    Route::post('reports/waste', [App\Http\Controllers\Admin\ManagerReportController::class, 'storeWaste'])->name('reports.waste')->middleware('check_permission:inventory.waste');
    Route::post('reports/expenses/categories', [App\Http\Controllers\Admin\ManagerReportController::class, 'storeExpenseCategory'])->name('reports.expenses.categories.store')->middleware('check_permission:reports.financial_view');
    Route::delete('reports/expenses/categories/{category}', [App\Http\Controllers\Admin\ManagerReportController::class, 'destroyExpenseCategory'])->name('reports.expenses.categories.destroy')->middleware('check_permission:reports.financial_view');
    Route::get('reports/supplier-statement/{supplier}', [App\Http\Controllers\Admin\ManagerReportController::class, 'supplierStatement'])->name('reports.supplier_statement')->middleware('check_permission:suppliers.view');

    // Settings Routes
    Route::get('settings', [App\Http\Controllers\Admin\SettingController::class, 'edit'])->name('settings.edit')->middleware('check_permission:users.manage');
    Route::post('settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update')->middleware('check_permission:users.manage');

    // Profile Routes
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    // 👥 HR & Payroll Module Routes
    Route::prefix('hr')->name('hr.')->group(function () {
        // Employees CRUD (perm: hr.employees)
        Route::resource('employees', App\Http\Controllers\Admin\HR\EmployeeController::class)->except(['show'])->middleware('check_permission:hr.employees');
        
        // Attendance Routes (perm: hr.attendance)
        Route::get('attendance', [App\Http\Controllers\Admin\HR\AttendanceController::class, 'index'])->name('attendance.index')->middleware('check_permission:hr.attendance');
        Route::post('attendance/manual', [App\Http\Controllers\Admin\HR\AttendanceController::class, 'manualAttendance'])->name('attendance.manual')->middleware('check_permission:hr.attendance');
        Route::post('attendance/bulk-absent', [App\Http\Controllers\Admin\HR\AttendanceController::class, 'bulkMarkAbsent'])->name('attendance.bulk-absent')->middleware('check_permission:hr.attendance');
        
        // Work Shifts CRUD inside Attendance
        Route::post('shifts', [App\Http\Controllers\Admin\HR\AttendanceController::class, 'storeShift'])->name('shifts.store')->middleware('check_permission:hr.attendance');
        Route::put('shifts/{shift}', [App\Http\Controllers\Admin\HR\AttendanceController::class, 'updateShift'])->name('shifts.update')->middleware('check_permission:hr.attendance');
        Route::delete('shifts/{shift}', [App\Http\Controllers\Admin\HR\AttendanceController::class, 'destroyShift'])->name('shifts.destroy')->middleware('check_permission:hr.attendance');
        
        // Adjustments & Advances (perm: hr.adjustments)
        Route::get('adjustments', [App\Http\Controllers\Admin\HR\AdjustmentController::class, 'index'])->name('adjustments.index')->middleware('check_permission:hr.adjustments');
        Route::post('adjustments/advances', [App\Http\Controllers\Admin\HR\AdjustmentController::class, 'storeAdvance'])->name('adjustments.advances.store')->middleware('check_permission:hr.adjustments');
        Route::post('adjustments/advances/{advance}/approve', [App\Http\Controllers\Admin\HR\AdjustmentController::class, 'approveAdvance'])->name('adjustments.advances.approve')->middleware('check_permission:hr.adjustments');
        Route::delete('adjustments/advances/{advance}', [App\Http\Controllers\Admin\HR\AdjustmentController::class, 'destroyAdvance'])->name('adjustments.advances.destroy')->middleware('check_permission:hr.adjustments');
        Route::post('adjustments/penalties-bonuses', [App\Http\Controllers\Admin\HR\AdjustmentController::class, 'storeAdjustment'])->name('adjustments.store')->middleware('check_permission:hr.adjustments');
        Route::delete('adjustments/penalties-bonuses/{adjustment}', [App\Http\Controllers\Admin\HR\AdjustmentController::class, 'destroyAdjustment'])->name('adjustments.destroy')->middleware('check_permission:hr.adjustments');
        
        // Payroll (perm: hr.payroll)
        Route::get('payroll', [App\Http\Controllers\Admin\HR\PayrollController::class, 'index'])->name('payroll.index')->middleware('check_permission:hr.payroll');
        Route::post('payroll/generate', [App\Http\Controllers\Admin\HR\PayrollController::class, 'generate'])->name('payroll.generate')->middleware('check_permission:hr.payroll');
        Route::post('payroll/{payroll}/pay', [App\Http\Controllers\Admin\HR\PayrollController::class, 'pay'])->name('payroll.pay')->middleware('check_permission:hr.payroll');
        Route::delete('payroll/{payroll}', [App\Http\Controllers\Admin\HR\PayrollController::class, 'destroy'])->name('payroll.destroy')->middleware('check_permission:hr.payroll');
    });
});

// Fullscreen Punch Clock Views & API Endpoint (Exempt from CSRF)
Route::post('api/hr/punch-clock', [App\Http\Controllers\Admin\HR\AttendanceController::class, 'punchClock'])->name('api.hr.punch_clock');
Route::get('hr/punch-clock', function () {
    return view('admin.hr.attendance.punch_clock');
})->name('hr.punch_clock.view');

