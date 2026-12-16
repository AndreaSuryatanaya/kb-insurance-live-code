<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/home', [HomeController::class, 'index']);
Route::get('/', [HomeController::class, 'welcome']);
Route::get('/login', [HomeController::class, 'login']);

Route::get('/customers', [CustomerController::class, 'index'])
    ->name('customer.index');

Route::get('/customers/{id}', [CustomerController::class, 'show'])
    ->name('customers.show');

// localhost:8000/customer/2