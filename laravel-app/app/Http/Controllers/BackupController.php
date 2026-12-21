<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backupService,
    ) {}

    public function store(Request $request): RedirectResponse|BinaryFileResponse
    {
        try {
            $res = $this->backupService->eginBabesKopia();
        } catch (\Throwable $e) {
            return back()->with('toast_errorea', 'Ezin izan da babes-kopia egin: '.$e->getMessage());
        }

        Log::channel('security')->info('sql_backup_created', [
            'user_id' => $request->user()?->id_langile,
            'filename' => $res['filename'],
            'download' => $request->boolean('download'),
            'ip' => $request->ip(),
        ]);

        if ($request->boolean('download')) {
            return response()->download($res['path'], $res['filename']);
        }

        return back()->with('toast_arrakasta', "Babes-kopia ondo gorde da: {$res['filename']}");
    }
}
