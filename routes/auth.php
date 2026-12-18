<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('password/change', function () {
        return view('auth.change-password');
    })->name('password.change');
});