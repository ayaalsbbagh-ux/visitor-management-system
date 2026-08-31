<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VisitPassController;

Route::get('/visits/{visit}/print', [VisitPassController::class, 'print'])
    ->name('visits.print')
    ->middleware(['auth']);
Route::get('/', function () {
    return view('welcome');
});
