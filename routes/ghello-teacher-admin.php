<?php

use Gegok12\HelloTeacher\Http\Controllers\AdminQuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/quotes', [AdminQuoteController::class, 'index'])->name('hello-teacher.admin.quotes.index');
Route::get('/quotes/create', [AdminQuoteController::class, 'create'])->name('hello-teacher.admin.quotes.create');
Route::post('/quotes', [AdminQuoteController::class, 'store'])->name('hello-teacher.admin.quotes.store');
Route::get('/quotes/{quote}/edit', [AdminQuoteController::class, 'edit'])->name('hello-teacher.admin.quotes.edit');
Route::put('/quotes/{quote}', [AdminQuoteController::class, 'update'])->name('hello-teacher.admin.quotes.update');
Route::delete('/quotes/{quote}', [AdminQuoteController::class, 'destroy'])->name('hello-teacher.admin.quotes.destroy');
