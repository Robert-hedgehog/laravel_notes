<?php

use App\Http\Controllers\NoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NoteController::class, 'home'])->name('home');
Route::get('/notes', [NoteController::class, 'page'])->name('notes.page');

Route::prefix('api/notes')->name('api.notes.')->group(function () {
    Route::get('/', [NoteController::class, 'index'])->name('index');
    Route::post('/', [NoteController::class, 'store'])->name('store');
    Route::put('/{note}', [NoteController::class, 'update'])->name('update');
    Route::patch('/{note}/toggle-done', [NoteController::class, 'toggleDone'])->name('toggle-done');
    Route::patch('/{note}/toggle-pin', [NoteController::class, 'togglePin'])->name('toggle-pin');
    Route::delete('/{note}', [NoteController::class, 'destroy'])->name('destroy');
});