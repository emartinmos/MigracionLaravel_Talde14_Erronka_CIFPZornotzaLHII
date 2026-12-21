<?php

namespace App\Http\Controllers;

use App\Models\Artikulua;
use App\Models\Kategoria;
use App\Models\Kokalekua;
use App\Services\ArtikuluaService;
use App\Services\XmlExportService;
use App\Services\XmlImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class InbentarioaController extends Controller
{
    public function __construct(
        private readonly ArtikuluaService $artikuluaService,
        private readonly XmlExportService $xmlExportService,
        private readonly XmlImportService $xmlImportService,
    ) {}

    public function index(): View
    {
        $artikuluak = Artikulua::with(['kategoria', 'kokalekua', 'aurkitzailea'])
            ->orderByDesc('sarrera_data')
            ->orderByDesc('id_artikulua')
            ->get();

        $kategoriak = Kategoria::orderBy('izena')->get();

        $artikuluJson = $artikuluak->map(static fn (Artikulua $a): array => [
            'id' => $a->id_artikulua,
            'izena' => $a->a_izena,
            'deskribapena' => $a->a_deskribapena,
            'kategoria_id' => $a->id_kategoria,
            'kategoria' => $a->kategoria?->izena ?? '—',
            'kokalekua' => $a->kokalekua?->kokaleku_osoa ?? '—',
            'sarrera_data' => $a->sarrera_data?->format('Y-m-d') ?? '—',
            'egoera' => $a->egoera?->value ?? 'aurkitua',
            'egoera_testua' => $a->egoera?->label() ?? 'Biltegian',
            'argazkia' => $a->argazkia,
            'argazkia_url' => $a->argazkiUrl(),
            'edit_url' => route('inbentarioa.edit', $a->id_artikulua),
            'delete_url' => route('inbentarioa.destroy', $a->id_artikulua),
        ])->values();

        return view('inbentarioa.index', [
            'artikuluak' => $artikuluak,
            'artikuluJson' => $artikuluJson,
            'kategoriak' => $kategoriak,
        ]);
    }

    public function edit(string $kodea): View
    {
        $artikulua = Artikulua::with(['kategoria', 'kokalekua'])->findOrFail($kodea);
        $kategoriak = Kategoria::orderBy('izena')->get();
        $kokalekuak = Kokalekua::orderBy('id_kokalekua')->get();

        return view('inbentarioa.edit', [
            'artikulua' => $artikulua,
            'kategoriak' => $kategoriak,
            'kokalekuak' => $kokalekuak,
        ]);
    }

    public function update(Request $request, string $kodea): RedirectResponse
    {
        $artikulua = Artikulua::findOrFail($kodea);

        $validated = $request->validate([
            'a_izena' => ['required', 'string', 'max:200'],
            'a_deskribapena' => ['required', 'string'],
            'id_kategoria' => ['nullable', 'integer', 'exists:KATEGORIA,id_kategoria'],
            'id_kokalekua' => ['nullable', 'integer', 'exists:KOKALEKUA,id_kokalekua'],
            'argazkia' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ]);

        try {
            $this->artikuluaService->eguneratu($artikulua, $validated, $request->file('argazkia'));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('toast_errorea', $e->getMessage());
        }

        return redirect()
            ->route('inbentarioa.index')
            ->with('toast_arrakasta', "Artikulua ondo eguneratu da: {$artikulua->id_artikulua}");
    }

    public function destroy(string $kodea): RedirectResponse
    {
        $artikulua = Artikulua::findOrFail($kodea);
        $ok = $this->artikuluaService->ezabatu($artikulua);

        if (! $ok) {
            return redirect()
                ->route('inbentarioa.index')
                ->with('toast_errorea', 'Ezin da ezabatu: artikuluak emanaldia lotuta dauka.');
        }

        return redirect()
            ->route('inbentarioa.index')
            ->with('toast_arrakasta', "Artikulua ezabatu da: {$kodea}");
    }

    public function exportXml(): RedirectResponse
    {
        $res = $this->xmlExportService->exportatu();

        return redirect()
            ->route('inbentarioa.index')
            ->with('toast_arrakasta', "XML fitxategia eguneratu da ({$res['exported']} artikulu).");
    }

    public function importXml(Request $request): RedirectResponse
    {
        $request->validate([
            'xml_fitxategia' => ['required', 'file', 'mimes:xml,txt', 'max:5120'],
        ]);

        $content = (string) file_get_contents($request->file('xml_fitxategia')->getRealPath());
        $emaitza = $this->xmlImportService->inportatuEdukia($content);

        return redirect()
            ->route('inbentarioa.index')
            ->with('xml_emaitza', $emaitza)
            ->with(
                $emaitza['eguneratuak'] > 0 ? 'toast_arrakasta' : 'toast_errorea',
                "XML inportazioa: {$emaitza['eguneratuak']} eguneratuta, {$emaitza['saltaturak']} saltatuta."
            );
    }
}
