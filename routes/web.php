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


Route::middleware('guest')->group(function () {
// landing 
Route::livewire('/','pages::landing.index')->name('landing');
});

Route::middleware('auth')->group(function () {

Route::livewire('/poisons','pages::landing.poison')->name('poison');


// movie streaming
Route::livewire('/stream/home', 'pages::home')->name('home');
Route::livewire('/stream/explore', 'pages::explore')->name('explore');
Route::livewire('/stream/movie/{id}', 'pages::show')->name('movie.show');
Route::livewire('/stream/series/{id}','pages::series')->name('series.show');

});

// radio listening  .. soon
