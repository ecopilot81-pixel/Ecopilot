<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ConsultasController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/consultas', [ConsultasController::class, 'ver']);

// Entrega a React un token CSRF asociado a la sesión del navegador.
Route::get('/csrf-token', fn () => response()->json(['csrf_token' => csrf_token()]));

