<?php

namespace App\Http\Controllers;

use App\Enums\EgoeraArtikulua;
use App\Enums\EgoeraErreklamazioa;
use App\Models\Artikulua;
use App\Models\Erreklamazioa;
use App\Models\Kategoria;
use App\Models\Mugimendua;
use App\Services\ArtikuluaService;
use Carbon\Carbon;
use Illuminate\View\View;

class PanelaController extends Controller
{
    public function __construct(
        private readonly ArtikuluaService $artikuluaService,
    ) {}

    public function index(): View
    {
        $this->artikuluaService->iraungituakEguneratu();

        $today = Carbon::today();
        $in30Days = $today->copy()->addDays(30);

        $kpi = [
            'biltegian' => Artikulua::where('egoera', EgoeraArtikulua::AURKITUA->value)->count(),
            'erreklamazio_irekiak' => Erreklamazioa::where('errek_egoera', EgoeraErreklamazioa::IREKITA->value)->count(),
            'iraungitzear' => Artikulua::where('egoera', EgoeraArtikulua::AURKITUA->value)
                ->whereBetween('iraungitze_data', [$today->format('Y-m-d'), $in30Days->format('Y-m-d')])
                ->count(),
            'iraungituak' => Artikulua::where('egoera', EgoeraArtikulua::IRAUNGITA->value)->count(),
        ];

        $azkenMugimenduak = Mugimendua::with('langilea')
            ->orderByDesc('data')
            ->orderByDesc('id_mugimendua')
            ->limit(15)
            ->get();

        $kategoriaKopuruak = Kategoria::withCount([
            'artikuluak as biltegian_kop' => fn ($q) => $q->where('egoera', EgoeraArtikulua::AURKITUA->value),
            'artikuluak as guztira_kop',
        ])->orderByDesc('guztira_kop')->get();

        return view('panela.index', [
            'kpi' => $kpi,
            'azkenMugimenduak' => $azkenMugimenduak,
            'kategoriaKopuruak' => $kategoriaKopuruak,
        ]);
    }
}
