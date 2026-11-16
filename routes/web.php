<?php

use Illuminate\Support\Facades\Route;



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



Route::livewire('/', 'pages::home')->name('home');
Route::livewire('/explore', 'pages::explore')->name('explore');
Route::livewire('/movie/{id}', 'pages::show')->name('movie.show');
Route::livewire('/series/{id}','pages::series')->name('series.show');