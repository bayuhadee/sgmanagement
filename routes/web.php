<?php

use App\Http\Controllers\PrintController;
use Illuminate\Support\Facades\Route;

/*
 * Semua halaman aplikasi dilayani panel Filament (app/Providers/Filament/AppPanelProvider.php).
 * Di sini hanya halaman cetak dokumen.
 */
Route::middleware('auth')->prefix('cetak')->group(function () {
    Route::get('/wo/{wo}', [PrintController::class, 'workOrder'])->name('wo.print');
    Route::get('/pr/{pr}', [PrintController::class, 'purchaseRequisition'])->name('pr.print');
    Route::get('/op/{op}', [PrintController::class, 'operationalProblem'])->name('op.print');
});
