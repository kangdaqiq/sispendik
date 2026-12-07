<?php

use App\Http\Controllers\Api\V1\PesertaDidikController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(['api.key', 'throttle:120,1'])
    ->group(function () {
        Route::get('/peserta-didik', [PesertaDidikController::class, 'index'])
            ->name('api.v1.peserta-didik.index');
        Route::get('/peserta-didik/{identifier}', [PesertaDidikController::class, 'show'])
            ->name('api.v1.peserta-didik.show');

        Route::get('/kelas', [PesertaDidikController::class, 'kelas'])
            ->name('api.v1.kelas.index');
        Route::get('/tahun-ajaran', [PesertaDidikController::class, 'tahunAjaran'])
            ->name('api.v1.tahun-ajaran.index');
    });
