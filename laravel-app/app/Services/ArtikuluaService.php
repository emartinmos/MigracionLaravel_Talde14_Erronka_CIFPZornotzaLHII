<?php

namespace App\Services;

use App\Enums\EgoeraArtikulua;
use App\Models\Artikulua;
use App\Models\Aurkitzailea;
use App\Models\Mugimendua;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ArtikuluaService
{
    public function __construct(
        private readonly XmlExportService $xmlExportService,
        private readonly ErreklamazioaMatchingService $matchingService,
    ) {}

    /**
     * Artikulu berria + aurkitzailea + mugimendua sortzen ditu transakzioan.
     *
     * @param  array<string, mixed>  $data
     * @return array{artikulua: Artikulua, bateragarriak: Collection<int, \App\Models\Erreklamazioa>}
     */
    public function erregistratu(array $data, ?UploadedFile $argazkiFitxategia, ?int $idLangile, bool $exportXml = true): array
    {
        $sarreraData = ! empty($data['sarrera_data'])
            ? Carbon::parse($data['sarrera_data'])->startOfDay()
            : Carbon::today();
        $iraungitzeData = $sarreraData->copy()->addDays(730);

        $argazkiIzena = null;
        if ($argazkiFitxategia !== null) {
            $argazkiIzena = $this->gordeArgazkia($argazkiFitxategia);
        }

        $artikulua = DB::transaction(function () use ($data, $sarreraData, $iraungitzeData, $argazkiIzena, $idLangile): Artikulua {
            $kodea = $this->sortuKodea($sarreraData);

            $artikulua = Artikulua::create([
                'id_artikulua' => $kodea,
                'a_izena' => trim((string) $data['a_izena']),
                'a_deskribapena' => trim((string) $data['a_deskribapena']),
                'egoera' => EgoeraArtikulua::AURKITUA->value,
                'iragankorra' => (bool) ($data['iragankorra'] ?? false),
                'sarrera_data' => $sarreraData->format('Y-m-d'),
                'iraungitze_data' => $iraungitzeData->format('Y-m-d'),
                'argazkia' => $argazkiIzena,
                'id_kategoria' => ! empty($data['id_kategoria']) ? (int) $data['id_kategoria'] : null,
                'id_kokalekua' => ! empty($data['id_kokalekua']) ? (int) $data['id_kokalekua'] : null,
            ]);

            Mugimendua::create([
                'mota' => 'sarrera',
                'deskribapena' => "Artikulua sisteman erregistratu da: {$kodea}",
                'id_artikulua' => $kodea,
                'id_langile' => $idLangile,
            ]);

            Aurkitzailea::create([
                'izena' => trim((string) $data['aurk_izena']),
                'abizena' => trim((string) $data['aurk_abizena']),
                'telefonoa' => trim((string) ($data['aurk_telefonoa'] ?? '')) ?: null,
                'emaila' => trim((string) ($data['aurk_emaila'] ?? '')) ?: null,
                'aurkipen_lekua' => trim((string) ($data['aurkipen_lekua'] ?? '')) ?: null,
                'id_artikulua' => $kodea,
            ]);

            return $artikulua;
        });

        $this->iraungituakEguneratu();
        $artikulua->refresh()->load(['kategoria', 'kokalekua', 'aurkitzailea']);

        if ($exportXml) {
            $this->xmlExportService->exportatu();
        }

        $bateragarriak = $this->matchingService->bilatuErreklamazioBateragarriak($artikulua);

        return [
            'artikulua' => $artikulua,
            'bateragarriak' => $bateragarriak,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function eguneratu(Artikulua $artikulua, array $data, ?UploadedFile $argazkiFitxategia = null, bool $exportXml = true): Artikulua
    {
        $argazkiIzena = $artikulua->argazkia;
        if ($argazkiFitxategia !== null) {
            $argazkiIzena = $this->gordeArgazkia($argazkiFitxategia);
        }

        try {
            $artikulua->update([
                'a_izena' => trim((string) $data['a_izena']),
                'a_deskribapena' => trim((string) $data['a_deskribapena']),
                'id_kategoria' => ! empty($data['id_kategoria']) ? (int) $data['id_kategoria'] : null,
                'id_kokalekua' => ! empty($data['id_kokalekua']) ? (int) $data['id_kokalekua'] : null,
                'argazkia' => $argazkiIzena,
            ]);
        } catch (QueryException $e) {
            throw new RuntimeException($e->errorInfo[2] ?? 'Errorea artikulua eguneratzean.');
        }

        if ($exportXml) {
            $this->xmlExportService->exportatu();
        }

        return $artikulua->refresh()->load(['kategoria', 'kokalekua']);
    }

    public function ezabatu(Artikulua $artikulua, bool $exportXml = true): bool
    {
        if ($artikulua->emanaldia()->exists()) {
            return false;
        }

        try {
            $artikulua->delete();
        } catch (QueryException $e) {
            Log::warning('ArtikuluaService::ezabatu errorea: '.$e->getMessage());

            return false;
        }

        if ($exportXml) {
            $this->xmlExportService->exportatu();
        }

        return true;
    }

    /**
     * Iraungitze-data gainditu duten artikuluak 'iraungita' egoerara pasatzen ditu
     * sp_iraungitakoak_kudeatu gordetako prozedura erabiliz.
     */
    public function iraungituakEguneratu(): int
    {
        try {
            DB::statement('CALL sp_iraungitakoak_kudeatu(@kop)');
            $row = DB::selectOne('SELECT @kop AS kop');
            $kop = (int) ($row->kop ?? 0);
            if ($kop > 0) {
                Log::info("ArtikuluaService::iraungituakEguneratu: {$kop} artikulu iraungita markatu dira.");
            }

            return $kop;
        } catch (\Throwable $e) {
            Log::warning('sp_iraungitakoak_kudeatu fallback: '.$e->getMessage());

            return Artikulua::where('egoera', EgoeraArtikulua::AURKITUA->value)
                ->whereNotNull('iraungitze_data')
                ->whereDate('iraungitze_data', '<', Carbon::today())
                ->update(['egoera' => EgoeraArtikulua::IRAUNGITA->value]);
        }
    }

    public function gordeArgazkia(UploadedFile $file): string
    {
        $dir = rtrim((string) config('galdutakoak.item_images_path'), '/\\');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $ext = 'jpg';
        }

        $filename = 'art_'.now()->format('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$ext;
        $file->move($dir, $filename);

        return $filename;
    }

    private function sortuKodea(Carbon $sarreraData): string
    {
        $urtea = $sarreraData->format('y');
        $row = DB::selectOne(
            'SELECT COALESCE(MAX(CAST(SUBSTRING(id_artikulua, 3, 3) AS UNSIGNED)), 0) + 1 AS hurrengo
             FROM ARTIKULUA
             WHERE id_artikulua LIKE ? FOR UPDATE',
            ["G-%-{$urtea}"]
        );

        $seq = max(1, (int) ($row->hurrengo ?? 1));

        return sprintf('G-%03d-%s', $seq, $urtea);
    }
}
