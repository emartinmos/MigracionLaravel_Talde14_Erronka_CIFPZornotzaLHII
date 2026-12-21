<?php

namespace App\Services;

use App\Enums\EgoeraArtikulua;
use App\Enums\EgoeraErreklamazioa;
use App\Models\Artikulua;
use App\Models\Emanaldia;
use App\Models\Erakundea;
use App\Models\Erreklamazioa;
use App\Models\Hartzailea;
use App\Models\Jabea;
use App\Models\Mugimendua;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EmanaldiaService
{
    public function __construct(
        private readonly XmlExportService $xmlExportService,
    ) {}

    /**
     * Emanaldia formalizatzen du (pertsona/NAN edo erakundea/IFZ) transakzio atomikoan.
     *
     * @param  array<string, mixed>  $data
     */
    public function formalizatu(array $data, UploadedFile $sinaduraFitxategia, ?int $idLangile, bool $exportXml = true): Emanaldia
    {
        $artikulua = Artikulua::findOrFail((string) $data['id_artikulua']);

        if ($artikulua->egoera === EgoeraArtikulua::BUELTATUA || $artikulua->emanaldia()->exists()) {
            throw new RuntimeException('Artikulu hau dagoeneko bueltatua izan da.');
        }

        $dokumentuBidea = $this->gordeSinadura($sinaduraFitxategia);
        $mota = ($data['hartzaile_mota'] ?? 'pertsona') === 'erakundea' ? 'erakundea' : 'pertsona';
        $telefonoa = trim((string) ($data['telefonoa'] ?? '')) ?: null;
        $emaila = trim((string) ($data['emaila'] ?? '')) ?: null;
        $helbidea = trim((string) ($data['helbidea'] ?? '')) ?: null;
        $oharrak = trim((string) ($data['oharrak'] ?? '')) ?: null;
        $erreklamazioId = ! empty($data['erreklamazio_id']) ? (int) $data['erreklamazio_id'] : null;

        try {
            $emanaldia = DB::transaction(function () use (
                $artikulua,
                $mota,
                $data,
                $telefonoa,
                $emaila,
                $helbidea,
                $oharrak,
                $dokumentuBidea,
                $idLangile,
                $erreklamazioId
            ): Emanaldia {
                if ($mota === 'erakundea') {
                    $ift = strtoupper(trim((string) $data['ift']));
                    $izenOfiziala = trim((string) $data['izen_ofiziala']);
                    $idHartzailea = $this->lortuEdoSortuErakundea($ift, $izenOfiziala, $telefonoa, $emaila, $helbidea);
                    $mugDesc = "Artikulua {$izenOfiziala} erakundeari eman zaio.";
                } else {
                    $nan = strtoupper(trim((string) $data['nan']));
                    $izena = trim((string) $data['izena']);
                    $abizena = trim((string) $data['abizena']);
                    $idHartzailea = $this->lortuEdoSortuJabea($nan, $izena, $abizena, $telefonoa, $emaila, $helbidea);
                    $mugDesc = "Artikulua {$izena} {$abizena}-ri eman zaio.";
                }

                // OHARRA: trg_emanaldia_eguneratu_artikulua triggerrak automatikoki
                // aldatzen du ARTIKULUA.egoera = 'bueltatua' INSERT honen ostean.
                $emanaldia = Emanaldia::create([
                    'emate_data' => Carbon::today()->format('Y-m-d'),
                    'oharrak' => $oharrak,
                    'dokumentu_bidea' => $dokumentuBidea,
                    'id_artikulua' => $artikulua->id_artikulua,
                    'id_hartzailea' => $idHartzailea,
                    'id_langile' => $idLangile,
                ]);

                Mugimendua::create([
                    'mota' => 'irteera_jabea',
                    'deskribapena' => $mugDesc,
                    'id_artikulua' => $artikulua->id_artikulua,
                    'id_langile' => $idLangile,
                ]);

                if ($erreklamazioId !== null && $erreklamazioId > 0) {
                    Erreklamazioa::where('id_erreklamazio', $erreklamazioId)
                        ->update(['errek_egoera' => EgoeraErreklamazioa::EBATZITA->value]);
                }

                return $emanaldia;
            });
        } catch (QueryException $e) {
            throw new RuntimeException($e->errorInfo[2] ?? 'Errorea emanaldia gordetzean.');
        }

        if ($exportXml) {
            $this->xmlExportService->exportatu();
        }

        return $emanaldia;
    }

    /**
     * Erreklamazio berria sortzen du (HARTZAILEA + JABEA berrerabiliz edo sortuz).
     *
     * @param  array<string, mixed>  $data
     */
    public function sortuErreklamazioa(array $data, ?int $idLangile): Erreklamazioa
    {
        return DB::transaction(function () use ($data, $idLangile): Erreklamazioa {
            $idHartzailea = $this->lortuEdoSortuJabea(
                strtoupper(trim((string) $data['nan'])),
                trim((string) $data['izena']),
                trim((string) $data['abizena']),
                trim((string) ($data['telefonoa'] ?? '')) ?: null,
                trim((string) ($data['emaila'] ?? '')) ?: null,
                null
            );

            return Erreklamazioa::create([
                'erreklamazio_data' => Carbon::today()->format('Y-m-d'),
                'errek_egoera' => EgoeraErreklamazioa::IREKITA->value,
                'deskribapen_bilatua' => trim((string) $data['deskribapena']),
                'id_hartzailea' => $idHartzailea,
                'id_kategoria' => (int) $data['id_kategoria'],
                'id_langile' => $idLangile,
            ]);
        });
    }

    public function gordeSinadura(UploadedFile $file): string
    {
        $dir = rtrim((string) config('galdutakoak.shared_data_path'), '/\\')
            .DIRECTORY_SEPARATOR
            .config('galdutakoak.signatures_dir', 'sinadurak');

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'pdf');
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            $ext = 'pdf';
        }

        $filename = 'sinadura_'.now()->format('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$ext;
        $file->move($dir, $filename);

        return $filename;
    }

    public function getSinaduraFullPath(string $filename): string
    {
        $safeName = basename($filename);

        return rtrim((string) config('galdutakoak.shared_data_path'), '/\\')
            .DIRECTORY_SEPARATOR
            .config('galdutakoak.signatures_dir', 'sinadurak')
            .DIRECTORY_SEPARATOR
            .$safeName;
    }

    private function lortuEdoSortuJabea(
        string $nan,
        string $izena,
        string $abizena,
        ?string $telefonoa,
        ?string $emaila,
        ?string $helbidea
    ): int {
        $existing = Jabea::where('nan', $nan)->first();
        if ($existing) {
            $updates = array_filter([
                'telefonoa' => $telefonoa,
                'emaila' => $emaila,
                'helbidea' => $helbidea,
            ], static fn ($v) => $v !== null && $v !== '');

            if ($updates !== []) {
                Hartzailea::where('id_hartzailea', $existing->id_hartzailea)->update($updates);
            }

            return (int) $existing->id_hartzailea;
        }

        $hartzailea = Hartzailea::create([
            'telefonoa' => $telefonoa,
            'emaila' => $emaila,
            'helbidea' => $helbidea,
        ]);

        Jabea::create([
            'id_hartzailea' => $hartzailea->id_hartzailea,
            'nan' => $nan,
            'izena' => $izena,
            'abizena' => $abizena,
        ]);

        return (int) $hartzailea->id_hartzailea;
    }

    private function lortuEdoSortuErakundea(
        string $ift,
        string $izenOfiziala,
        ?string $telefonoa,
        ?string $emaila,
        ?string $helbidea
    ): int {
        $existing = Erakundea::where('ift', $ift)->first();
        if ($existing) {
            $updates = array_filter([
                'telefonoa' => $telefonoa,
                'emaila' => $emaila,
                'helbidea' => $helbidea,
            ], static fn ($v) => $v !== null && $v !== '');

            if ($updates !== []) {
                Hartzailea::where('id_hartzailea', $existing->id_hartzailea)->update($updates);
            }

            return (int) $existing->id_hartzailea;
        }

        $hartzailea = Hartzailea::create([
            'telefonoa' => $telefonoa,
            'emaila' => $emaila,
            'helbidea' => $helbidea,
        ]);

        Erakundea::create([
            'id_hartzailea' => $hartzailea->id_hartzailea,
            'ift' => $ift,
            'izen_ofiziala' => $izenOfiziala,
        ]);

        return (int) $hartzailea->id_hartzailea;
    }
}
