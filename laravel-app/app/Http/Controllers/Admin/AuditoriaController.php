<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mugimendua;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditoriaController extends Controller
{
    public function index(): View
    {
        $mugimenduak = Mugimendua::with('langilea')
            ->orderByDesc('data')
            ->orderByDesc('id_mugimendua')
            ->get();

        $mugimenduJson = $mugimenduak->map(static fn (Mugimendua $m): array => [
            'id' => $m->id_mugimendua,
            'data' => $m->data?->format('Y-m-d H:i:s') ?? '—',
            'data_eguna' => $m->data?->format('Y-m-d') ?? '',
            'langilea' => $m->langilea?->izenOsoa() ?? '—',
            'ekintza' => $m->deskribapena,
            'mota' => $m->mota ?? 'orokorra',
            'artikulua' => $m->id_artikulua ?? '—',
        ])->values();

        return view('admin.auditoria', [
            'mugimenduJson' => $mugimenduJson,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Log::channel('security')->info('audit_csv_exported', [
            'user_id' => $request->user()?->id_langile,
            'ip' => $request->ip(),
        ]);

        $mugimenduak = Mugimendua::with('langilea')
            ->orderByDesc('data')
            ->orderByDesc('id_mugimendua')
            ->get();

        return response()->streamDownload(function () use ($mugimenduak): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM Excel bateragarritasunerako
            fwrite($out, "\xEF\xBB\xBF");
            fwrite($out, "DATA;LANGILEA;EKINTZA;XEHETASUNAK\n");

            foreach ($mugimenduak as $m) {
                $row = [
                    $this->esc($m->data?->format('Y-m-d H:i:s') ?? ''),
                    $this->esc($m->langilea?->izenOsoa() ?? '—'),
                    $this->esc((string) $m->deskribapena),
                    $this->esc((string) ($m->id_artikulua ?? '—')),
                ];
                fwrite($out, '"'.implode('";"', $row)."\"\n");
            }

            fclose($out);
        }, 'auditoria_'.now()->format('Ymd_His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function esc(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            $value = "'".$value;
        }

        return str_replace('"', '""', $value);
    }
}
