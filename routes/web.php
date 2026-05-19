<?php

use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DocumentController::class, 'index'])->name('documents.index');
Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
Route::get('/documents/{document}/state', [DocumentController::class, 'state'])->name('documents.state');
Route::patch('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
Route::post('/documents/{document}/cursor', [DocumentController::class, 'cursor'])->name('documents.cursor');
Route::post('/documents/{document}/revisions/{revision}/restore', [DocumentController::class, 'restore'])->name('documents.revisions.restore');
