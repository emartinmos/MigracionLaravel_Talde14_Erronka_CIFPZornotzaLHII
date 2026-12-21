<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artikulua;
use App\Models\Kategoria;
use App\Models\Kokalekua;
use App\Models\Langilea;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminPanelaController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
    ) {}

    public function index(): View
    {
        return view('admin.panela', [
            'kpi' => [
                'langileak' => Langilea::count(),
                'artikuluak' => Artikulua::count(),
                'kategoriak' => Kategoria::count(),
                'kokalekuak' => Kokalekua::count(),
            ],
            'dbKonektatuta' => $this->backupService->egiaztatuKonexioa(),
            'azkenKopia' => $this->backupService->irakurriAzkenKopiaData(),
        ]);
    }

    public function checkDb(): RedirectResponse
    {
        $ok = $this->backupService->egiaztatuKonexioa();

        return redirect()
            ->route('admin.panela')
            ->with(
                $ok ? 'toast_arrakasta' : 'toast_errorea',
                $ok ? 'Datu-basearen konexioa aktibo dago.' : 'Ezin izan da datu-basearekin konektatu.'
            );
    }
}
