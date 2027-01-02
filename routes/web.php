<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ResumeController;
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
Route::get('/resume', [ResumeController::class, 'show'])->name('resume');
Route::post('/resume', [ResumeController::class, 'store'])->name('resume.store');
