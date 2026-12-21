<?php

namespace App\Services;

use App\Exceptions\XmlPatroiException;
use App\Models\Artikulua;
use Illuminate\Support\Facades\Log;

class XmlExportService
{
    private const KODEA_PATROIA = '/^G-\d{3}-\d{2}$/';
    private const IZENA_PATROIA = '/^[^\x00-\x1F]{1,200}$/u';
    private const ARGAZKIA_PATROIA = '/^.*\.(jpg|jpeg|png|gif|webp)$/i';

    public function getXmlPath(): string
    {
        return rtrim((string) config('galdutakoak.shared_data_path'), '/\\')
            .DIRECTORY_SEPARATOR
            .config('galdutakoak.xml_filename', 'artikuluak.xml');
    }

    /**
     * Artikuluak XML fitxategira esportatzen ditu (idazketa atomikoa).
     *
     * @return array{path: string, exported: int, skipped: int}
     */
    public function exportatu(): array
    {
        $artikuluak = Artikulua::with('kategoria')
            ->orderBy('id_artikulua')
            ->get();

        $exported = 0;
        $skipped = 0;

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<artikuluak>',
        ];

        foreach ($artikuluak as $a) {
            try {
                $this->balioztatu('id', (string) $a->id_artikulua, self::KODEA_PATROIA);
                $this->balioztatu('izena', (string) $a->a_izena, self::IZENA_PATROIA);
            } catch (XmlPatroiException $e) {
                Log::warning('XmlExportService: patroi-errorea saltatu — '.$e->getMessage());
                $skipped++;

                continue;
            }

            $kategoria = $a->kategoria?->izena ?? '';
            $egoera = $a->egoera ? $a->egoera->xmlValue() : '';
            $sarreraData = $a->sarrera_data ? $a->sarrera_data->format('Y-m-d') : '';
            $argazkia = (string) ($a->argazkia ?? '');
            if ($argazkia !== '' && ! preg_match(self::ARGAZKIA_PATROIA, $argazkia)) {
                $argazkia = '';
            }

            $lines[] = '  <artikulua>';
            $lines[] = '    <id>'.$this->esc((string) $a->id_artikulua).'</id>';
            $lines[] = '    <izena>'.$this->esc((string) $a->a_izena).'</izena>';
            $lines[] = '    <deskribapena>'.$this->esc((string) ($a->a_deskribapena ?? '')).'</deskribapena>';
            $lines[] = '    <kategoria>'.$this->esc($kategoria).'</kategoria>';
            $lines[] = '    <egoera>'.$this->esc($egoera).'</egoera>';
            $lines[] = '    <sarreraData>'.$this->esc($sarreraData).'</sarreraData>';
            $lines[] = '    <argazkia>'.$this->esc($argazkia).'</argazkia>';
            $lines[] = '  </artikulua>';
            $exported++;
        }

        $lines[] = '</artikuluak>';
        $content = implode("\n", $lines)."\n";

        $path = $this->getXmlPath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $tmpPath = $path.'.tmp.'.uniqid('', true);
        file_put_contents($tmpPath, $content, LOCK_EX);
        rename($tmpPath, $path);

        Log::info("XmlExportService: XML exportatua ({$exported} artikulu, {$skipped} saltatuta) -> {$path}");

        return [
            'path' => $path,
            'exported' => $exported,
            'skipped' => $skipped,
        ];
    }

    /**
     * @throws XmlPatroiException
     */
    private function balioztatu(string $eremua, string $balioa, string $patroia): void
    {
        if ($balioa === '' || ! preg_match($patroia, $balioa)) {
            throw new XmlPatroiException($eremua, $balioa);
        }
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
