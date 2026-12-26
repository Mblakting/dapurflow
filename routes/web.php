<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BomPlannerController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\MenuItemController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::get('/track/{token}', [PublicTrackingController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:30,1')
    ->name('tracking.public');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/admin/audit-check', fn () => response()->view('admin.audit-check'))
        ->middleware('role:admin')
        ->name('admin.audit-check');

    Route::prefix('ingredients')->name('ingredients.')->group(function () {
        Route::get('/', [IngredientController::class, 'index'])->name('index');
        Route::get('/create', [IngredientController::class, 'create'])->middleware('role:admin')->name('create');
        Route::post('/', [IngredientController::class, 'store'])->middleware('role:admin')->name('store');
        Route::get('/{ingredient}', [IngredientController::class, 'show'])->name('show');
        Route::get('/{ingredient}/edit', [IngredientController::class, 'edit'])->middleware('role:admin')->name('edit');
        Route::put('/{ingredient}', [IngredientController::class, 'update'])->middleware('role:admin')->name('update');
        Route::delete('/{ingredient}', [IngredientController::class, 'destroy'])->middleware('role:admin')->name('destroy');
        Route::post('/{ingredient}/adjust-stock', [IngredientController::class, 'adjustStock'])->middleware('role:admin')->name('adjust-stock');
    });

    Route::prefix('menus')->name('menus.')->group(function () {
        Route::get('/', [MenuItemController::class, 'index'])->name('index');
        Route::get('/create', [MenuItemController::class, 'create'])->middleware('role:admin')->name('create');
        Route::post('/', [MenuItemController::class, 'store'])->middleware('role:admin')->name('store');
        Route::get('/{menuItem}', [MenuItemController::class, 'show'])->name('show');
        Route::get('/{menuItem}/edit', [MenuItemController::class, 'edit'])->middleware('role:admin')->name('edit');
        Route::put('/{menuItem}', [MenuItemController::class, 'update'])->middleware('role:admin')->name('update');
        Route::delete('/{menuItem}', [MenuItemController::class, 'destroy'])->middleware('role:admin')->name('destroy');
    });

    Route::get('/menu-items', [MenuItemController::class, 'index'])->name('menu-items.index');
    Route::get('/menu-items/create', [MenuItemController::class, 'create'])
        ->middleware('role:admin')
        ->name('menu-items.create');

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->name('create');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->middleware('role:admin')->name('destroy');
    });

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/create', [OrderController::class, 'create'])->name('create');
        Route::post('/', [OrderController::class, 'store'])->name('store');
        Route::post('/preview-bom', [OrderController::class, 'previewBom'])->name('preview-bom');
        Route::post('/{order}/transition', [OrderController::class, 'transitionStatus'])->name('transition');
        Route::post('/{order}/payments', [OrderController::class, 'recordPayment'])->name('payments.store');
        Route::get('/{order}/invoice', [OrderController::class, 'invoice'])->name('invoice');
        Route::get('/{order}/label', [OrderController::class, 'label'])->name('label');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
    });

    Route::get('/bom-planner', [BomPlannerController::class, 'index'])->name('bom-planner');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('role:admin')->name('audit-logs');
    Route::get('/reports', [ReportController::class, 'index'])->middleware('role:admin')->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->middleware('role:admin')->name('reports.export-csv');
});
