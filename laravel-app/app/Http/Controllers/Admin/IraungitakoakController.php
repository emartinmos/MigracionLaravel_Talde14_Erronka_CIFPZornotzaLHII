<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EgoeraArtikulua;
use App\Http\Controllers\Controller;
use App\Models\Artikulua;
use App\Services\ArtikuluaService;
use Illuminate\View\View;

class IraungitakoakController extends Controller
{
    public function __construct(
        private readonly ArtikuluaService $artikuluaService,
    ) {}

    public function index(): View
    {
        $this->artikuluaService->iraungituakEguneratu();

        $iraungituak = Artikulua::with(['aurkitzailea', 'kategoria', 'kokalekua'])
            ->where('egoera', EgoeraArtikulua::IRAUNGITA->value)
            ->orderBy('sarrera_data')
            ->get();

        return view('admin.iraungitakoak', [
            'iraungituak' => $iraungituak,
        ]);
    }
}
