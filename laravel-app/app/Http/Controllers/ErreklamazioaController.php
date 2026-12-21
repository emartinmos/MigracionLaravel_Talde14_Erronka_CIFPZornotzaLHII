<?php

namespace App\Http\Controllers;

use App\Enums\EgoeraArtikulua;
use App\Enums\EgoeraErreklamazioa;
use App\Models\Artikulua;
use App\Models\Erreklamazioa;
use App\Models\Kategoria;
use App\Services\EmanaldiaService;
use App\Services\ErreklamazioaMatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ErreklamazioaController extends Controller
{
    public function __construct(
        private readonly EmanaldiaService $emanaldiaService,
        private readonly ErreklamazioaMatchingService $matchingService,
    ) {}

    public function index(): View
    {
        $erreklamazioak = Erreklamazioa::with(['hartzailea.jabea', 'kategoria', 'langilea'])
            ->orderByDesc('erreklamazio_data')
            ->orderByDesc('id_erreklamazio')
            ->get();

        $biltegikoak = Artikulua::with(['kategoria', 'kokalekua'])
            ->where('egoera', EgoeraArtikulua::AURKITUA->value)
            ->orderByDesc('sarrera_data')
            ->get();

        $erreklamazioJson = $erreklamazioak->map(function (Erreklamazioa $err) use ($biltegikoak): array {
            $bateragarriak = $this->matchingService->bilatuBateragarriak($err, $biltegikoak);

            return [
                'id' => $err->id_erreklamazio,
                'data' => $err->erreklamazio_data?->format('Y-m-d') ?? '—',
                'egoera' => $err->errek_egoera?->value ?? 'irekita',
                'egoera_testua' => $err->errek_egoera?->label() ?? 'Irekita',
                'deskribapena' => $err->deskribapen_bilatua,
                'kategoria' => $err->kategoria?->izena ?? '—',
                'jabea_nan' => $err->hartzailea?->jabea?->nan ?? '—',
                'jabea_izena' => $err->hartzailea?->jabea?->izena ?? '',
                'jabea_abizena' => $err->hartzailea?->jabea?->abizena ?? '',
                'jabea_osoa' => $err->hartzailea?->izenOsoa() ?? '—',
                'telefonoa' => $err->hartzailea?->telefonoa ?? '—',
                'emaila' => $err->hartzailea?->emaila ?? '—',
                'egoera_url' => route('erreklamazioak.egoera', $err->id_erreklamazio),
                'emanaldia_url' => route('emanaldia.create', ['erreklamazio_id' => $err->id_erreklamazio]),
                'bateragarriak' => $bateragarriak->map(static fn (Artikulua $a): array => [
                    'id' => $a->id_artikulua,
                    'izena' => $a->a_izena,
                    'deskribapena' => $a->a_deskribapena,
                    'kokalekua' => $a->kokalekua?->kokaleku_osoa ?? '—',
                    'sarrera_data' => $a->sarrera_data?->format('Y-m-d') ?? '—',
                    'emanaldia_url' => route('emanaldia.create', [
                        'erreklamazio_id' => $err->id_erreklamazio,
                        'artikulu_id' => $a->id_artikulua,
                    ]),
                ])->values()->all(),
            ];
        })->values();

        return view('erreklamazioak.index', [
            'erreklamazioJson' => $erreklamazioJson,
            'kategoriak' => Kategoria::orderBy('izena')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nan' => ['required', 'string', 'max:15'],
            'izena' => ['required', 'string', 'max:100'],
            'abizena' => ['required', 'string', 'max:100'],
            'telefonoa' => ['nullable', 'string', 'max:20'],
            'emaila' => ['nullable', 'email', 'max:100'],
            'id_kategoria' => ['required', 'integer', 'exists:KATEGORIA,id_kategoria'],
            'deskribapena' => ['required', 'string'],
        ]);

        $err = $this->emanaldiaService->sortuErreklamazioa($validated, $request->user()?->id_langile);

        return redirect()
            ->route('erreklamazioak.index')
            ->with('toast_arrakasta', "Erreklamazioa ondo sortu da: E-{$err->id_erreklamazio}");
    }

    public function updateEgoera(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'egoera' => ['required', Rule::in(array_column(EgoeraErreklamazioa::cases(), 'value'))],
        ]);

        $err = Erreklamazioa::findOrFail($id);
        $err->update(['errek_egoera' => $validated['egoera']]);

        return redirect()
            ->route('erreklamazioak.index')
            ->with('toast_arrakasta', "Erreklamazioaren egoera eguneratu da (E-{$id}).");
    }
}
