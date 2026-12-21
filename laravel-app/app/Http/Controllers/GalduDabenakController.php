<?php

namespace App\Http\Controllers;

use App\Models\Erreklamazioa;
use Illuminate\View\View;

class GalduDabenakController extends Controller
{
    public function index(): View
    {
        $erreklamazioak = Erreklamazioa::with(['hartzailea.jabea', 'kategoria'])
            ->orderByDesc('erreklamazio_data')
            ->orderByDesc('id_erreklamazio')
            ->get();

        $zerrendaJson = $erreklamazioak->map(static fn (Erreklamazioa $e): array => [
            'id' => $e->id_erreklamazio,
            'data' => $e->erreklamazio_data?->format('Y-m-d') ?? '',
            'izena' => $e->hartzailea?->jabea?->izena ?? '—',
            'abizena' => $e->hartzailea?->jabea?->abizena ?? '—',
            'telefonoa' => $e->hartzailea?->telefonoa ?? '—',
            'emaila' => $e->hartzailea?->emaila ?? '—',
            'kategoria' => $e->kategoria?->izena ?? '—',
            'deskribapena' => $e->deskribapen_bilatua,
            'egoera' => $e->errek_egoera?->value ?? 'irekita',
            'egoera_testua' => $e->errek_egoera?->label() ?? 'Irekita',
        ])->values();

        return view('galdu-dabenak.index', [
            'zerrendaJson' => $zerrendaJson,
        ]);
    }
}
