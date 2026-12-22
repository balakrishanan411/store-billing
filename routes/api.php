<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/low-stock', [ProductController::class, 'lowStock']);

Route::get('/customers', [CustomerController::class, 'show']);           // ?email=
Route::get('/customers/orders', [CustomerController::class, 'orders']);  // ?email=

Route::post('/orders', [OrderController::class, 'store']);
