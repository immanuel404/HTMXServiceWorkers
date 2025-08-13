<?php

use Illuminate\Support\Facades\Route;

// Catch all route for SPA
// (except API and other backend routes)
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
