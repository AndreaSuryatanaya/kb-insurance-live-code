<?php

use App\Http\Controllers\Customer\CustomerController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/test-403', fn() => abort(403));
Route::get('/test-404', fn() => abort(404));
Route::get('/test-500', fn() => abort(500));

Route::get('/home', [HomeController::class, 'index']);
Route::get('/', [HomeController::class, 'welcome']);
Route::get('/login', [HomeController::class, 'login']);


Route::redirect('/', '/customers');
Route::get('/customers', [CustomerController::class, 'index'])
    ->name('customers.index');
Route::get('/customers', [CustomerController::class, 'index'])
    ->name('customers.index');

Route::get('/customers/create', [CustomerController::class, 'create'])
    ->name('customers.create');

Route::post('/customers', [CustomerController::class, 'store'])
    ->name('customers.store');

Route::get('/customers/trash', [CustomerController::class, 'trash'])
    ->name('customers.trash');

Route::get('/customers/{id}', [CustomerController::class, 'show'])
    ->name('customers.show');

Route::get('/customers/{id}/edit', [CustomerController::class, 'edit'])
    ->name('customers.edit');

Route::put('/customers/{id}', [CustomerController::class, 'update'])
    ->name('customers.update');

Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])
    ->name('customers.destroy');

Route::patch('/customers/{id}/restore', [CustomerController::class, 'restore'])
    ->name('customers.restore');    
// localhost:8000/customer/2