<?php

namespace App\Http\Controllers;

use App\Enums\EgoeraArtikulua;
use App\Models\Artikulua;
use App\Models\Erreklamazioa;
use App\Services\EmanaldiaService;
use App\Services\ErreklamazioaMatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmanaldiaController extends Controller
{
    public function __construct(
        private readonly EmanaldiaService $emanaldiaService,
        private readonly ErreklamazioaMatchingService $matchingService,
    ) {}

    public function create(Request $request): View
    {
        $artikuluak = Artikulua::with(['kategoria', 'kokalekua', 'aurkitzailea'])
            ->where('egoera', EgoeraArtikulua::AURKITUA->value)
            ->orderBy('id_artikulua')
            ->get();

        $prefill = [
            'hartzaile_mota' => 'pertsona',
            'id_artikulua' => (string) $request->query('artikulu_id', ''),
            'erreklamazio_id' => null,
            'iraungitakoa' => false,
            'nan' => '',
            'izena' => '',
            'abizena' => '',
            'ift' => '',
            'izen_ofiziala' => '',
            'telefonoa' => '',
            'emaila' => '',
            'helbidea' => '',
            'atzera_url' => route('panela'),
        ];

        if ($request->filled('erreklamazio_id')) {
            $err = Erreklamazioa::with(['hartzailea.jabea'])->find((int) $request->query('erreklamazio_id'));
            if ($err) {
                $prefill['erreklamazio_id'] = $err->id_erreklamazio;
                $prefill['nan'] = $err->hartzailea?->jabea?->nan ?? '';
                $prefill['izena'] = $err->hartzailea?->jabea?->izena ?? '';
                $prefill['abizena'] = $err->hartzailea?->jabea?->abizena ?? '';
                $prefill['telefonoa'] = $err->hartzailea?->telefonoa ?? '';
                $prefill['emaila'] = $err->hartzailea?->emaila ?? '';
                $prefill['helbidea'] = $err->hartzailea?->helbidea ?? '';
                $prefill['atzera_url'] = route('erreklamazioak.index');

                if ($prefill['id_artikulua'] === '') {
                    $matches = $this->matchingService->bilatuBateragarriak($err, $artikuluak);
                    if ($matches->isNotEmpty()) {
                        $prefill['id_artikulua'] = $matches->first()->id_artikulua;
                    }
                }
            }
        } elseif ($request->filled('iraungitakoa')) {
            $iraung = Artikulua::with(['kategoria', 'kokalekua', 'aurkitzailea'])
                ->find((string) $request->query('iraungitakoa'));

            if ($iraung && $iraung->egoera === EgoeraArtikulua::IRAUNGITA) {
                $artikuluak = collect([$iraung]);
                $prefill['id_artikulua'] = $iraung->id_artikulua;
                $prefill['iraungitakoa'] = true;
                $prefill['atzera_url'] = route('admin.iraungitakoak.index');
                $mota = $request->query('mota') === 'erakundea' ? 'erakundea' : 'pertsona';
                $prefill['hartzaile_mota'] = $mota;

                if ($mota === 'pertsona' && $iraung->aurkitzailea) {
                    $prefill['izena'] = $iraung->aurkitzailea->izena ?? '';
                    $prefill['abizena'] = $iraung->aurkitzailea->abizena ?? '';
                    $prefill['telefonoa'] = $iraung->aurkitzailea->telefonoa ?? '';
                    $prefill['emaila'] = $iraung->aurkitzailea->emaila ?? '';
                }
            }
        }

        $artikuluMap = $artikuluak->keyBy('id_artikulua')->map(static fn (Artikulua $a): array => [
            'id' => $a->id_artikulua,
            'izena' => $a->a_izena,
            'kokalekua' => $a->kokalekua?->kokaleku_osoa ?? '—',
            'sarrera_data' => $a->sarrera_data?->format('Y-m-d') ?? '—',
            'egoera' => $a->egoera?->label() ?? 'Biltegian',
        ]);

        return view('emanaldia.create', [
            'artikuluak' => $artikuluak,
            'artikuluMap' => $artikuluMap,
            'prefill' => $prefill,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mota = $request->input('hartzaile_mota') === 'erakundea' ? 'erakundea' : 'pertsona';

        $rules = [
            'id_artikulua' => ['required', 'string', 'exists:ARTIKULUA,id_artikulua'],
            'hartzaile_mota' => ['required', 'in:pertsona,erakundea'],
            'telefonoa' => ['nullable', 'string', 'max:20'],
            'emaila' => ['nullable', 'email', 'max:100'],
            'helbidea' => ['nullable', 'string', 'max:200'],
            'oharrak' => ['nullable', 'string'],
            'erreklamazio_id' => ['nullable', 'integer', 'exists:ERREKLAMAZIOA,id_erreklamazio'],
            'sinadura' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'atzera_url' => ['nullable', 'string'],
        ];

        if ($mota === 'erakundea') {
            $rules['ift'] = ['required', 'string', 'max:20'];
            $rules['izen_ofiziala'] = ['required', 'string', 'max:150'];
        } else {
            $rules['nan'] = ['required', 'string', 'max:15'];
            $rules['izena'] = ['required', 'string', 'max:100'];
            $rules['abizena'] = ['required', 'string', 'max:100'];
        }

        $validated = $request->validate($rules);

        try {
            $this->emanaldiaService->formalizatu(
                $validated,
                $request->file('sinadura'),
                $request->user()?->id_langile
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('toast_errorea', $e->getMessage());
        }

        $target = match (true) {
            ! empty($validated['erreklamazio_id']) => route('erreklamazioak.index'),
            $request->boolean('iraungitakoa') => route('admin.iraungitakoak.index'),
            default => route('emanaldia.create'),
        };

        return redirect($target)->with('toast_arrakasta', 'Emanaldia ondo formalizatu da.');
    }

    public function sinadura(Request $request, string $fitxategia): BinaryFileResponse
    {
        $path = $this->emanaldiaService->getSinaduraFullPath($fitxategia);
        if (! is_file($path)) {
            abort(404);
        }

        Log::channel('security')->info('signature_downloaded', [
            'user_id' => $request->user()?->id_langile,
            'file' => basename($path),
            'ip' => $request->ip(),
        ]);

        return response()->download($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
