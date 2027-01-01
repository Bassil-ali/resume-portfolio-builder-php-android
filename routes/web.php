<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Pages are migrated here one at a time from the plain-PHP files in the
| repository root, which keep working until their replacement lands.
|
*/

Route::get('/', HomeController::class)->name('home');
