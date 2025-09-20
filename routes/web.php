<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserSearchController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/tenants/{tenant}/users/search', [UserSearchController::class, 'index']);
Route::get('/dashboard', [DashboardController::class, 'index']);