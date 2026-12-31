<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FirmController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ReturnableMaterialController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectExpenseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DatabaseBackupController;

// Redirect root to dashboard or login
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Firms Management (Superadmin can Create, Update, Delete)
    Route::get('/firms/print', [FirmController::class, 'printReport'])->name('firms.print');
    Route::resource('firms', FirmController::class);

    // Read-only View routes for Superadmin, full access for Admins/Users
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/print', [UserController::class, 'printReport'])->name('users.print');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show')->whereNumber('user');
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->name('roles.show')->whereNumber('role');
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/print', [CustomerController::class, 'printReport'])->name('customers.print');
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('/suppliers/print', [SupplierController::class, 'printReport'])->name('suppliers.print');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/print', [CategoryController::class, 'printReport'])->name('categories.print');
    Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
    Route::get('/brands/print', [BrandController::class, 'printReport'])->name('brands.print');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/print', [ProductController::class, 'printReport'])->name('products.print');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/{purchase}/print', [PurchaseController::class, 'printInvoice'])->name('purchases.print');
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}/invoice', [SaleController::class, 'printInvoice'])->name('sales.invoice');
    Route::get('/returnable', [ReturnableMaterialController::class, 'index'])->name('returnable.index');
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/print', [ProjectController::class, 'printReport'])->name('projects.print');
    Route::get('/projects/expenses', [ProjectExpenseController::class, 'index'])->name('projects.expenses.index');
    Route::get('/projects/expenses/print', [ProjectExpenseController::class, 'printReport'])->name('projects.expenses.print');
    Route::get('/database/download', [DatabaseBackupController::class, 'download'])->name('database.download');

    // Reports (View Only)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/sales', [ReportController::class, 'salesReport'])->name('reports.sales');
    Route::get('/reports/sales/print', [ReportController::class, 'printSalesReport'])->name('reports.sales.print');
    Route::get('/reports/purchases', [ReportController::class, 'purchasesReport'])->name('reports.purchases');
    Route::get('/reports/purchases/print', [ReportController::class, 'printPurchasesReport'])->name('reports.purchases.print');
    Route::get('/reports/inventory', [ReportController::class, 'inventoryReport'])->name('reports.inventory');
    Route::get('/reports/inventory/print', [ReportController::class, 'printInventoryReport'])->name('reports.inventory.print');
    Route::get('/reports/product-stock', [ReportController::class, 'productStockReport'])->name('reports.product-stock');
    Route::get('/reports/product-stock/print', [ReportController::class, 'printProductStockReport'])->name('reports.product-stock.print');
    Route::get('/reports/user-activity', [ReportController::class, 'userActivityReport'])->name('reports.user-activity');
    Route::get('/reports/user-activity/print', [ReportController::class, 'printUserActivityReport'])->name('reports.user-activity.print');
    Route::get('/reports/profit-loss', [ReportController::class, 'profitLossReport'])->name('reports.profit-loss');
    Route::get('/reports/return-products', [ReportController::class, 'returnProductsReport'])->name('reports.return-products');
    Route::get('/reports/return-products/print', [ReportController::class, 'printReturnProductsReport'])->name('reports.return-products.print');
    Route::get('/reports/product-logs', [ReportController::class, 'productLogsReport'])->name('reports.product-logs');
    Route::get('/reports/product-logs/print', [ReportController::class, 'printProductLogsReport'])->name('reports.product-logs.print');
    Route::get('/reports/transaction-logs', [ReportController::class, 'transactionLogsReport'])->name('reports.transaction-logs');
    Route::get('/reports/transaction-logs/print', [ReportController::class, 'printTransactionLogsReport'])->name('reports.transaction-logs.print');

    // Write Routes (Restricted for Superadmin - view-only enforcement)
    Route::middleware([\App\Http\Middleware\RestrictSuperadminWrite::class])->group(function () {
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::patch('/roles/{role}', [RoleController::class, 'update']);
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::patch('/customers/{customer}', [CustomerController::class, 'update']);
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::patch('/suppliers/{supplier}', [SupplierController::class, 'update']);
        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
        Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::patch('/brands/{brand}', [BrandController::class, 'update']);
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');

        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');

        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::post('/purchases/{purchase}/update-payment-status', [PurchaseController::class, 'updatePaymentStatus'])->name('purchases.update-payment-status');
        Route::delete('/purchases/{purchase}/payments/{payment}', [PurchaseController::class, 'destroyPayment'])->name('purchases.payments.destroy');
        Route::get('/purchases/{purchase}/edit', [PurchaseController::class, 'edit'])->name('purchases.edit');
        Route::put('/purchases/{purchase}', [PurchaseController::class, 'update'])->name('purchases.update');
        Route::patch('/purchases/{purchase}', [PurchaseController::class, 'update']);
        Route::delete('/purchases/{purchase}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');

        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::post('/sales/{sale}/update-payment-status', [SaleController::class, 'updatePaymentStatus'])->name('sales.update-payment-status');
        Route::delete('/sales/{sale}/payments/{payment}', [SaleController::class, 'destroyPayment'])->name('sales.payments.destroy');
        Route::get('/sales/{sale}/edit', [SaleController::class, 'edit'])->name('sales.edit');
        Route::put('/sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
        Route::patch('/sales/{sale}', [SaleController::class, 'update']);
        Route::delete('/sales/{sale}', [SaleController::class, 'destroy'])->name('sales.destroy');

        Route::get('/returnable/create', [ReturnableMaterialController::class, 'create'])->name('returnable.create');
        Route::post('/returnable', [ReturnableMaterialController::class, 'store'])->name('returnable.store');
        Route::get('/returnable/{returnable_material}/edit', [ReturnableMaterialController::class, 'edit'])->name('returnable.edit');
        Route::put('/returnable/{returnable_material}', [ReturnableMaterialController::class, 'update'])->name('returnable.update');
        Route::patch('/returnable/{returnable_material}', [ReturnableMaterialController::class, 'update']);
        Route::delete('/returnable/{returnable_material}', [ReturnableMaterialController::class, 'destroy'])->name('returnable.destroy');

        Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::patch('/projects/{project}', [ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        // Project Expense write routes
        Route::post('/projects/expenses/store', [ProjectExpenseController::class, 'storeGeneral'])->name('projects.expenses.store-general');
        Route::post('/projects/{project}/expenses', [ProjectExpenseController::class, 'store'])->name('projects.expenses.store');
        Route::put('/projects/{project}/expenses/{expense}', [ProjectExpenseController::class, 'update'])->name('projects.expenses.update');
        Route::delete('/projects/{project}/expenses/{expense}', [ProjectExpenseController::class, 'destroy'])->name('projects.expenses.destroy');
    });

    // Parameterised show routes (defined after static /create routes)
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::get('/sales/{sale}/challan', [SaleController::class, 'challan'])->name('sales.challan');
    Route::get('/sales/{sale}/print-challan', [SaleController::class, 'printChallan'])->name('sales.print-challan');

    Route::get('/returnable/{returnable_material}', [ReturnableMaterialController::class, 'show'])->name('returnable.show');
    Route::get('/returnable/{returnable_material}/challan', [ReturnableMaterialController::class, 'challan'])->name('returnable.challan');
    Route::get('/returnable/{returnable_material}/invoice', [ReturnableMaterialController::class, 'printInvoice'])->name('returnable.invoice');
    Route::get('/returnable/{returnable_material}/print', [ReturnableMaterialController::class, 'printChallan'])->name('returnable.print');

    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/print', [ProjectController::class, 'printSingle'])->name('projects.print-single');
    Route::get('/projects/{project}/expenses/{expense}/download', [ProjectExpenseController::class, 'download'])->name('projects.expenses.download');
});
