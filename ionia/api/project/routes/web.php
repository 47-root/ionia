<?php

use Illuminate\Support\Facades\Route;

// Public routes (No authentication required)
Route::view('/register', 'register');
Route::view('/login', 'login');

Route::middleware(['auth:web'])->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    Route::get('/home', function () {
        return view('home');
    });

    Route::view('/profile', 'profile');
    Route::view('/dashboard', 'dashboard');
    Route::view('/swap', 'swap');
    Route::view('/schedule', 'schedule');
    Route::view('/wallet-manager', 'manager.wallet-manager');
});