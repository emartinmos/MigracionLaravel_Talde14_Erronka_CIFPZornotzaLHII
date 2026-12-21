<?php

namespace App\Http\Controllers\Api;

use App\Enums\EgoeraArtikulua;
use App\Enums\EgoeraErreklamazioa;
use App\Http\Controllers\Controller;
use App\Models\Artikulua;
use App\Models\Erreklamazioa;
use App\Models\Kategoria;
use App\Models\Kokalekua;
use App\Models\Langilea;
use App\Models\Mugimendua;
use App\Services\ArtikuluaService;
use App\Services\EmanaldiaService;
use App\Services\ErreklamazioaMatchingService;
use App\Services\XmlExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OfflineSyncController extends Controller
{
    public function __construct(
        private readonly ArtikuluaService $artikuluaService,
        private readonly EmanaldiaService $emanaldiaService,
        private readonly ErreklamazioaMatchingService $matchingService,
        private readonly XmlExportService $xmlExportService,
    ) {}

    public function snapshot(Request $request): JsonResponse
    {
        /** @var Langilea $user */
        $user = $request->user();
        $user->loadMissing('rola');

        $artikuluak = Artikulua::with(['kategoria', 'kokalekua'])
            ->orderByDesc('sarrera_data')
            ->orderByDesc('id_artikulua')
            ->get();

        $biltegikoak = $artikuluak->where('egoera', EgoeraArtikulua::AURKITUA)->values();

        $erreklamazioak = [];
        if ($user->canManageOperations()) {
            $erreklamazioak = Erreklamazioa::with(['hartzailea.jabea', 'kategoria'])
                ->orderByDesc('erreklamazio_data')
                ->orderByDesc('id_erreklamazio')
                ->get()
                ->map(function (Erreklamazioa $err) use ($biltegikoak): array {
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
                })->values()->all();
        }

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id_langile,
                'izena' => $user->izenOsoa(),
                'rola' => $user->rolaIzena(),
            ],
            'artikuluak' => $artikuluak->map(static fn (Artikulua $a): array => [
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
            ])->values(),
            'kategoriak' => Kategoria::orderBy('izena')->get(['id_kategoria', 'izena']),
            'kokalekuak' => Kokalekua::orderBy('id_kokalekua')->get()->map(static fn (Kokalekua $k): array => [
                'id_kokalekua' => $k->id_kokalekua,
                'armairua' => $k->armairua,
                'apala' => $k->apala,
                'bha_da' => $k->bha_da,
                'kokaleku_osoa' => $k->kokaleku_osoa,
            ])->values(),
            'erreklamazioak' => $erreklamazioak,
            'mugimenduak' => Mugimendua::with('langilea')
                ->orderByDesc('data')
                ->limit(30)
                ->get()
                ->map(static fn (Mugimendua $m): array => [
                    'id' => $m->id_mugimendua,
                    'data' => $m->data?->format('Y-m-d H:i') ?? '—',
                    'langilea' => $m->langilea?->izenOsoa() ?? '—',
                    'deskribapena' => $m->deskribapena,
                    'artikulua' => $m->id_artikulua ?? '—',
                ])->values(),
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        /** @var Langilea $user */
        $user = $request->user();
        $user->loadMissing('rola');

        $rawOps = $request->input('operations', []);
        if (is_string($rawOps)) {
            $decoded = json_decode($rawOps, true);
            $operations = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawOps)) {
            $operations = $rawOps;
        } else {
            $operations = [];
        }

        if (count($operations) > 50) {
            return response()->json([
                'message' => 'Gehienez 50 eragiketa sinkronizatu daitezke batera.',
            ], 422);
        }

        $results = [];
        $needsXmlExport = false;

        foreach ($operations as $op) {
            $uuid = (string) ($op['client_uuid'] ?? '');
            $action = (string) ($op['action'] ?? '');
            $entityId = $op['entity_id'] ?? null;
            $payload = is_array($op['payload'] ?? null) ? $op['payload'] : [];

            if ($uuid === '' || $action === '') {
                $results[] = [
                    'client_uuid' => $uuid,
                    'status' => 'failed',
                    'error' => 'Eragiketa baliogabea (client_uuid edo action falta da).',
                ];

                continue;
            }

            $cacheKey = 'offline_sync:'.$uuid;
            $lock = Cache::lock('offline_sync_lock:'.$uuid, 15);
            try {
                $res = $lock->block(10, function () use ($cacheKey, $user, $request, $uuid, $action, $entityId, $payload, &$needsXmlExport): array {
                    if (Cache::has($cacheKey)) {
                        return array_merge((array) Cache::get($cacheKey), ['idempotent' => true]);
                    }

                    $execRes = $this->executeOperation($user, $request, $uuid, $action, $entityId, $payload);
                    if ($execRes['export_xml'] ?? false) {
                        $needsXmlExport = true;
                    }
                    unset($execRes['export_xml']);
                    Cache::put($cacheKey, $execRes, now()->addDays(7));

                    return $execRes;
                });
                $results[] = $res;
            } catch (\Throwable $e) {
                $results[] = [
                    'client_uuid' => $uuid,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
            }
        }

        if ($needsXmlExport) {
            $this->xmlExportService->exportatu();
        }

        return response()->json([
            'synced_at' => now()->toIso8601String(),
            'results' => $results,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function executeOperation(
        Langilea $user,
        Request $request,
        string $uuid,
        string $action,
        mixed $entityId,
        array $payload
    ): array {
        return match ($action) {
            'artikulua.create' => $this->syncArtikuluaCreate($user, $request, $uuid, $payload),
            'artikulua.update' => $this->syncArtikuluaUpdate($user, $request, $uuid, (string) $entityId, $payload),
            'erreklamazioa.create' => $this->syncErreklamazioaCreate($user, $uuid, $payload),
            'erreklamazioa.status' => $this->syncErreklamazioaStatus($user, $uuid, (int) $entityId, $payload),
            'emanaldia.create' => $this->syncEmanaldiaCreate($user, $request, $uuid, $payload),
            'kategoria.create' => $this->syncKategoriaCreate($user, $uuid, $payload),
            'kokalekua.create' => $this->syncKokalekuaCreate($user, $uuid, $payload),
            default => throw new \RuntimeException("Eragiketa ezezaguna: {$action}"),
        };
    }

    private function syncArtikuluaCreate(Langilea $user, Request $request, string $uuid, array $payload): array
    {
        $v = Validator::make($payload, [
            'a_izena' => ['required', 'string', 'max:200'],
            'id_kategoria' => ['required', 'integer', 'exists:KATEGORIA,id_kategoria'],
            'a_deskribapena' => ['required', 'string'],
            'sarrera_data' => ['nullable', 'date'],
            'id_kokalekua' => ['nullable', 'integer', 'exists:KOKALEKUA,id_kokalekua'],
            'iragankorra' => ['nullable'],
            'aurkipen_lekua' => ['nullable', 'string', 'max:200'],
            'aurk_izena' => ['required', 'string', 'max:100'],
            'aurk_abizena' => ['required', 'string', 'max:100'],
            'aurk_telefonoa' => ['nullable', 'string', 'max:20'],
            'aurk_emaila' => ['nullable', 'email', 'max:100'],
        ]);

        if ($v->fails()) {
            throw new \RuntimeException($v->errors()->first());
        }

        $photo = $request->file("file_{$uuid}_argazkia");
        if ($photo !== null) {
            $fv = Validator::make(['argazkia' => $photo], [
                'argazkia' => ['file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            ]);
            if ($fv->fails()) {
                throw new \RuntimeException($fv->errors()->first());
            }
        }
        $res = $this->artikuluaService->erregistratu($v->validated(), $photo, $user->id_langile, false);

        return [
            'client_uuid' => $uuid,
            'status' => 'synced',
            'server_id' => $res['artikulua']->id_artikulua,
            'export_xml' => true,
        ];
    }

    private function syncArtikuluaUpdate(Langilea $user, Request $request, string $uuid, string $kodea, array $payload): array
    {
        if (! $user->canManageOperations()) {
            throw new \RuntimeException('Ez duzu baimenik artikuluak editatzeko.');
        }

        $artikulua = Artikulua::find($kodea);
        if (! $artikulua) {
            throw new \RuntimeException("Artikulua ez da aurkitu: {$kodea}");
        }

        $v = Validator::make($payload, [
            'a_izena' => ['required', 'string', 'max:200'],
            'a_deskribapena' => ['required', 'string'],
            'id_kategoria' => ['nullable', 'integer', 'exists:KATEGORIA,id_kategoria'],
            'id_kokalekua' => ['nullable', 'integer', 'exists:KOKALEKUA,id_kokalekua'],
        ]);

        if ($v->fails()) {
            throw new \RuntimeException($v->errors()->first());
        }

        $photo = $request->file("file_{$uuid}_argazkia");
        if ($photo !== null) {
            $fv = Validator::make(['argazkia' => $photo], [
                'argazkia' => ['file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            ]);
            if ($fv->fails()) {
                throw new \RuntimeException($fv->errors()->first());
            }
        }
        $this->artikuluaService->eguneratu($artikulua, $v->validated(), $photo, false);

        return [
            'client_uuid' => $uuid,
            'status' => 'synced',
            'server_id' => $artikulua->id_artikulua,
            'export_xml' => true,
        ];
    }

    private function syncErreklamazioaCreate(Langilea $user, string $uuid, array $payload): array
    {
        if (! $user->canManageOperations()) {
            throw new \RuntimeException('Ez duzu baimenik erreklamazioak sortzeko.');
        }

        $v = Validator::make($payload, [
            'nan' => ['required', 'string', 'max:15'],
            'izena' => ['required', 'string', 'max:100'],
            'abizena' => ['required', 'string', 'max:100'],
            'telefonoa' => ['nullable', 'string', 'max:20'],
            'emaila' => ['nullable', 'email', 'max:100'],
            'id_kategoria' => ['required', 'integer', 'exists:KATEGORIA,id_kategoria'],
            'deskribapena' => ['required', 'string'],
        ]);

        if ($v->fails()) {
            throw new \RuntimeException($v->errors()->first());
        }

        $err = $this->emanaldiaService->sortuErreklamazioa($v->validated(), $user->id_langile);

        return [
            'client_uuid' => $uuid,
            'status' => 'synced',
            'server_id' => $err->id_erreklamazio,
        ];
    }

    private function syncErreklamazioaStatus(Langilea $user, string $uuid, int $id, array $payload): array
    {
        if (! $user->canManageOperations()) {
            throw new \RuntimeException('Ez duzu baimenik erreklamazioak aldatzeko.');
        }

        $v = Validator::make($payload, [
            'egoera' => ['required', Rule::in(array_column(EgoeraErreklamazioa::cases(), 'value'))],
        ]);

        if ($v->fails()) {
            throw new \RuntimeException($v->errors()->first());
        }

        $err = Erreklamazioa::find($id);
        if (! $err) {
            throw new \RuntimeException("Erreklamazioa ez da aurkitu: E-{$id}");
        }

        $err->update(['errek_egoera' => $payload['egoera']]);

        return [
            'client_uuid' => $uuid,
            'status' => 'synced',
            'server_id' => $err->id_erreklamazio,
        ];
    }

    private function syncEmanaldiaCreate(Langilea $user, Request $request, string $uuid, array $payload): array
    {
        if (! $user->canManageOperations()) {
            throw new \RuntimeException('Ez duzu baimenik emanaldiak formalizatzeko.');
        }

        $sinadura = $request->file("file_{$uuid}_sinadura");
        $fv = Validator::make(['sinadura' => $sinadura], [
            'sinadura' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        if ($fv->fails()) {
            throw new \RuntimeException($fv->errors()->first());
        }

        $mota = ($payload['hartzaile_mota'] ?? 'pertsona') === 'erakundea' ? 'erakundea' : 'pertsona';
        $rules = [
            'id_artikulua' => ['required', 'string', 'exists:ARTIKULUA,id_artikulua'],
            'hartzaile_mota' => ['required', 'in:pertsona,erakundea'],
            'telefonoa' => ['nullable', 'string', 'max:20'],
            'emaila' => ['nullable', 'email', 'max:100'],
            'helbidea' => ['nullable', 'string', 'max:200'],
            'oharrak' => ['nullable', 'string'],
            'erreklamazio_id' => ['nullable', 'integer', 'exists:ERREKLAMAZIOA,id_erreklamazio'],
        ];
        if ($mota === 'erakundea') {
            $rules['ift'] = ['required', 'string', 'max:20'];
            $rules['izen_ofiziala'] = ['required', 'string', 'max:150'];
        } else {
            $rules['nan'] = ['required', 'string', 'max:15'];
            $rules['izena'] = ['required', 'string', 'max:100'];
            $rules['abizena'] = ['required', 'string', 'max:100'];
        }

        $v = Validator::make($payload, $rules);
        if ($v->fails()) {
            throw new \RuntimeException($v->errors()->first());
        }

        $emanaldia = $this->emanaldiaService->formalizatu($v->validated(), $sinadura, $user->id_langile, false);

        return [
            'client_uuid' => $uuid,
            'status' => 'synced',
            'server_id' => $emanaldia->id_emanaldia,
            'export_xml' => true,
        ];
    }

    private function syncKategoriaCreate(Langilea $user, string $uuid, array $payload): array
    {
        if (! $user->isAdmin()) {
            throw new \RuntimeException('Administratzaile baimena behar da.');
        }

        $v = Validator::make($payload, ['izena' => ['required', 'string', 'max:50']]);
        if ($v->fails()) {
            throw new \RuntimeException($v->errors()->first());
        }

        $kat = Kategoria::create(['izena' => trim((string) $payload['izena'])]);

        return [
            'client_uuid' => $uuid,
            'status' => 'synced',
            'server_id' => $kat->id_kategoria,
        ];
    }

    private function syncKokalekuaCreate(Langilea $user, string $uuid, array $payload): array
    {
        if (! $user->isAdmin()) {
            throw new \RuntimeException('Administratzaile baimena behar da.');
        }

        $v = Validator::make($payload, [
            'armairua' => ['required', 'string', 'max:50'],
            'apala' => ['nullable', 'string', 'max:50'],
            'bha_da' => ['nullable'],
        ]);
        if ($v->fails()) {
            throw new \RuntimeException($v->errors()->first());
        }

        $kok = Kokalekua::create([
            'armairua' => strtoupper(trim((string) $payload['armairua'])),
            'apala' => trim((string) ($payload['apala'] ?? '')) ?: null,
            'bha_da' => (bool) ($payload['bha_da'] ?? false),
        ]);

        return [
            'client_uuid' => $uuid,
            'status' => 'synced',
            'server_id' => $kok->id_kokalekua,
        ];
    }
}
