<?php

namespace App\Console\Commands;

use App\Services\ArtikuluaService;
use App\Services\XmlExportService;
use Illuminate\Console\Command;

class EguneratuIraungituakCommand extends Command
{
    protected $signature = 'galdutakoak:eguneratu-iraungituak';
    protected $description = 'Iraungitze-data gainditu duten artikuluak iraungita markatu eta XML eguneratzen du.';

    public function handle(ArtikuluaService $artikuluaService, XmlExportService $xmlExportService): int
    {
        $kop = $artikuluaService->iraungituakEguneratu();
        $this->info("Iraungitutako artikuluak eguneratuta: {$kop}");

        $res = $xmlExportService->exportatu();
        $this->info("XML eguneratuta: {$res['exported']} artikulu -> {$res['path']}");

        return self::SUCCESS;
    }
}
