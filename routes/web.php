<?php

use App\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'billing');
Route::get('/orders/{order}/invoice', InvoiceController::class)->name('orders.invoice');
