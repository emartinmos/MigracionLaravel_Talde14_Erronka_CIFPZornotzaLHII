<?php

namespace App\Http\Controllers;

use App\Models\Kategoria;
use App\Models\Kokalekua;
use App\Services\ArtikuluaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ErregistroaController extends Controller
{
    public function __construct(
        private readonly ArtikuluaService $artikuluaService,
    ) {}

    public function create(): View
    {
        return view('erregistroa.create', [
            'kategoriak' => Kategoria::orderBy('izena')->get(),
            'kokalekuak' => Kokalekua::orderBy('id_kokalekua')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'a_izena' => ['required', 'string', 'max:200'],
            'id_kategoria' => ['required', 'integer', 'exists:KATEGORIA,id_kategoria'],
            'a_deskribapena' => ['required', 'string'],
            'sarrera_data' => ['nullable', 'date'],
            'id_kokalekua' => ['nullable', 'integer', 'exists:KOKALEKUA,id_kokalekua'],
            'iragankorra' => ['nullable', 'boolean'],
            'aurkipen_lekua' => ['nullable', 'string', 'max:200'],
            'aurk_izena' => ['required', 'string', 'max:100'],
            'aurk_abizena' => ['required', 'string', 'max:100'],
            'aurk_telefonoa' => ['nullable', 'string', 'max:20'],
            'aurk_emaila' => ['nullable', 'email', 'max:100'],
            'argazkia' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ]);

        $res = $this->artikuluaService->erregistratu(
            $validated,
            $request->file('argazkia'),
            $request->user()?->id_langile
        );

        $redirect = redirect()
            ->route('erregistroa.create')
            ->with('toast_arrakasta', 'Artikulua ondo erregistratu da: '.$res['artikulua']->id_artikulua);

        if ($res['bateragarriak']->isNotEmpty()) {
            $abisua = $res['bateragarriak']->map(static fn ($err): array => [
                'id' => $err->id_erreklamazio,
                'jabea' => $err->hartzailea?->izenOsoa() ?? '—',
                'telefonoa' => $err->hartzailea?->telefonoa ?? '—',
                'deskribapena' => $err->deskribapen_bilatua,
                'emanaldia_url' => route('emanaldia.create', [
                    'erreklamazio_id' => $err->id_erreklamazio,
                    'artikulu_id' => $res['artikulua']->id_artikulua,
                ]),
            ])->all();

            $redirect->with('erreklamazio_bateragarriak', $abisua);
        }

        return $redirect;
    }
}
