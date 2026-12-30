<?php

use App\Http\Controllers\ApproveDocumentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('do')
    ->name('do.')
    ->controller(ApproveDocumentController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/simpan/{id?}', 'simpan')->name('simpan');
        Route::delete('/{id}/file', 'hapusFile')->name('hapus');
        Route::get('/{id}/download', 'download')->name('download');
        Route::post('/{id}/upload', 'upload')->name('upload');
    });