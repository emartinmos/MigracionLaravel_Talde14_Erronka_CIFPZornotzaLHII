<?php

use App\Http\Controllers\Admin\AdminPanelaController;
use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\IraungitakoakController;
use App\Http\Controllers\Admin\KategoriaController;
use App\Http\Controllers\Admin\KokalekuaController;
use App\Http\Controllers\Admin\LangileaController;
use App\Http\Controllers\Api\OfflineSyncController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\EmanaldiaController;
use App\Http\Controllers\ErregistroaController;
use App\Http\Controllers\ErreklamazioaController;
use App\Http\Controllers\GalduDabenakController;
use App\Http\Controllers\InbentarioaController;
use App\Http\Controllers\PanelaController;
use Illuminate\Support\Facades\Route;

// Hasiera -> Login edo Panela
Route::get('/', fn () => auth()->check() ? redirect()->route('panela') : redirect()->route('login'));

// Hizkuntza aldaketa (EU / ES)
Route::get('/hizkuntza/{locale}', [LoginController::class, 'switchLocale'])
    ->whereIn('locale', ['eu', 'es'])
    ->name('locale.switch');

// Autentifikazioa
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('login.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Rol guztientzat (Administratzailea, Langilea, Ikuslea)
    Route::get('/panela', [PanelaController::class, 'index'])->name('panela');
    Route::get('/inbentarioa', [InbentarioaController::class, 'index'])->name('inbentarioa.index');
    Route::get('/erregistroa', [ErregistroaController::class, 'create'])->name('erregistroa.create');
    Route::post('/erregistroa', [ErregistroaController::class, 'store'])->name('erregistroa.store');

    // Offline PWA sinkronizazio APIa
    Route::prefix('/api/offline')->name('api.offline.')->middleware('throttle:30,1')->group(function (): void {
        Route::get('/snapshot', [OfflineSyncController::class, 'snapshot'])->name('snapshot');
        Route::post('/sync', [OfflineSyncController::class, 'sync'])->name('sync');
    });

    // Kudeaketa operatiboa (Administratzailea + Langilea soilik)
    Route::middleware('role:Administratzailea,Langilea')->group(function (): void {
        Route::get('/inbentarioa/{kodea}/editatu', [InbentarioaController::class, 'edit'])->name('inbentarioa.edit');
        Route::put('/inbentarioa/{kodea}', [InbentarioaController::class, 'update'])->name('inbentarioa.update');
        Route::delete('/inbentarioa/{kodea}', [InbentarioaController::class, 'destroy'])->name('inbentarioa.destroy');
        Route::post('/inbentarioa/xml/export', [InbentarioaController::class, 'exportXml'])->name('inbentarioa.xml.export');
        Route::post('/inbentarioa/xml/import', [InbentarioaController::class, 'importXml'])->name('inbentarioa.xml.import');

        Route::get('/erreklamazioak', [ErreklamazioaController::class, 'index'])->name('erreklamazioak.index');
        Route::post('/erreklamazioak', [ErreklamazioaController::class, 'store'])->name('erreklamazioak.store');
        Route::patch('/erreklamazioak/{id}/egoera', [ErreklamazioaController::class, 'updateEgoera'])
            ->whereNumber('id')
            ->name('erreklamazioak.egoera');

        Route::get('/emanaldia', [EmanaldiaController::class, 'create'])->name('emanaldia.create');
        Route::post('/emanaldia', [EmanaldiaController::class, 'store'])->name('emanaldia.store');
        Route::get('/sinadurak/{fitxategia}', [EmanaldiaController::class, 'sinadura'])
            ->where('fitxategia', '[A-Za-z0-9._-]+')
            ->name('emanaldia.sinadura');

        Route::get('/galdu-dabenak', [GalduDabenakController::class, 'index'])->name('galdu-dabenak.index');
        Route::post('/babes-kopia', [BackupController::class, 'store'])->name('babes-kopia.store');
    });

    // Administrazio Panela (Administratzailea soilik)
    Route::prefix('/admin')->name('admin.')->middleware('role:Administratzailea')->group(function (): void {
        Route::get('/', [AdminPanelaController::class, 'index'])->name('panela');
        Route::post('/db-egiaztatu', [AdminPanelaController::class, 'checkDb'])->name('check-db');

        Route::get('/langileak', [LangileaController::class, 'index'])->name('langileak.index');
        Route::post('/langileak', [LangileaController::class, 'store'])->name('langileak.store');
        Route::put('/langileak/{id}', [LangileaController::class, 'update'])->whereNumber('id')->name('langileak.update');
        Route::delete('/langileak/{id}', [LangileaController::class, 'destroy'])->whereNumber('id')->name('langileak.destroy');

        Route::get('/kategoriak', [KategoriaController::class, 'index'])->name('kategoriak.index');
        Route::post('/kategoriak', [KategoriaController::class, 'store'])->name('kategoriak.store');
        Route::put('/kategoriak/{id}', [KategoriaController::class, 'update'])->whereNumber('id')->name('kategoriak.update');
        Route::delete('/kategoriak/{id}', [KategoriaController::class, 'destroy'])->whereNumber('id')->name('kategoriak.destroy');

        Route::get('/kokalekuak', [KokalekuaController::class, 'index'])->name('kokalekuak.index');
        Route::post('/kokalekuak', [KokalekuaController::class, 'store'])->name('kokalekuak.store');
        Route::put('/kokalekuak/{id}', [KokalekuaController::class, 'update'])->whereNumber('id')->name('kokalekuak.update');
        Route::delete('/kokalekuak/{id}', [KokalekuaController::class, 'destroy'])->whereNumber('id')->name('kokalekuak.destroy');

        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::get('/auditoria/csv', [AuditoriaController::class, 'exportCsv'])->name('auditoria.csv');

        Route::get('/iraungitakoak', [IraungitakoakController::class, 'index'])->name('iraungitakoak.index');
    });
});
