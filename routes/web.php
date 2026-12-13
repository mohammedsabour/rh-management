<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventaireParEmplacementController;
use App\Http\Controllers\EtiquetteController;
use App\Http\Controllers\InventaireComptableController;
use App\Http\Controllers\EmployeesAttestationController;
use App\Http\Controllers\PvCommissionController;
use App\Http\Controllers\PvFinalController;
use App\Http\Controllers\PvReformeController;
use App\Http\Controllers\StockPdfController;
use App\Http\Controllers\StockRapportController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->get('/inventaire/par-emplacement', InventaireParEmplacementController::class)
      ->name('inventaire.par-emplacement');
Route::middleware('auth')->get('/inventaire/etiquettes', [EtiquetteController::class, 'index'])
    ->name('inventaire.etiquettes');
Route::middleware('auth')->get('/inventaire/inventaire-comptable', InventaireComptableController::class)
    ->name('inventaire.comptable');
Route::middleware('auth')->get('/Employe/{user}/attestation', EmployeesAttestationController::class)
    ->name('employee.attestation.download');
Route::middleware('auth')->get('/recolement/commissions/{commission}/pv', PvCommissionController::class)
    ->name('recolement.pv-commission');
Route::middleware('auth')->get('/recolement/{inventaire}/pv-final', PvFinalController::class)
    ->name('recolement.pv-final');
Route::middleware('auth')->get('/reformes/{reforme}/pv', PvReformeController::class)
    ->name('reformes.pv');
Route::middleware('auth')->get('/stock/bons-entree/{bonEntree}/pdf', [StockPdfController::class, 'bonEntree'])
    ->name('stock.bon-entree.pdf');
Route::middleware('auth')->get('/stock/demandes/{demande}/pdf', [StockPdfController::class, 'demande'])
    ->name('stock.demande.pdf');
Route::middleware('auth')->get('/stock/rapports/etat-stock', [StockRapportController::class, 'etat'])
    ->name('stock.rapport.etat');
Route::middleware('auth')->get('/stock/rapports/journal', [StockRapportController::class, 'journal'])
    ->name('stock.rapport.journal');