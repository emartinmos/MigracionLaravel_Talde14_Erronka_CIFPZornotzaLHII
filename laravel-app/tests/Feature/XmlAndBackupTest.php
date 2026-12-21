<?php

namespace Tests\Feature;

use App\Enums\EgoeraArtikulua;
use App\Models\Artikulua;
use App\Services\BackupService;
use App\Services\XmlExportService;
use App\Services\XmlImportService;
use DOMDocument;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class XmlAndBackupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_xml_export_validates_against_official_frontend_xsd(): void
    {
        $service = app(XmlExportService::class);
        $res = $service->exportatu();

        $this->assertGreaterThanOrEqual(7, $res['exported']);
        $this->assertFileExists($res['path']);

        $dom = new DOMDocument();
        $dom->load($res['path']);
        $this->assertTrue(
            $dom->schemaValidate((string) config('galdutakoak.xsd_schema_path')),
            'Exportatutako artikuluak.xml fitxategiak frontend/xsd/artikuluak.xsd bete behar du.'
        );
    }

    public function test_xml_import_updates_existing_items_and_blocks_xxe(): void
    {
        $importService = app(XmlImportService::class);

        // XXE saiakera blokeatu behar du
        $xxe = '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><artikuluak><artikulua><id>&xxe;</id><egoera>IRAUNGITA</egoera></artikulua></artikuluak>';
        $xxeRes = $importService->inportatuEdukia($xxe);
        $this->assertSame(0, $xxeRes['eguneratuak']);
        $this->assertStringContainsString('XXE', $xxeRes['mezuak'][0]);

        // XML baliozkoa
        $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<artikuluak>
  <artikulua>
    <id>G-004-26</id>
    <egoera>IRAUNGITA</egoera>
  </artikulua>
  <artikulua>
    <id>G-999-99</id>
    <egoera>BILTEGIAN</egoera>
  </artikulua>
</artikuluak>
XML;
        $res = $importService->inportatuEdukia($xml);
        $this->assertSame(1, $res['eguneratuak']);
        $this->assertSame(1, $res['saltaturak']);
        $this->assertSame(EgoeraArtikulua::IRAUNGITA, Artikulua::find('G-004-26')->egoera);
    }

    public function test_audit_csv_download_and_sql_backup(): void
    {
        $this->actingAsRole('admin');

        $csvRes = $this->get('/admin/auditoria/csv');
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFDATA;LANGILEA;EKINTZA;XEHETASUNAK", $csvContent);
        $this->assertStringContainsString('G-001-26', $csvContent);

        $backup = app(BackupService::class)->eginBabesKopia();
        $this->assertFileExists($backup['path']);
        $sql = (string) file_get_contents($backup['path']);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=0;', $sql);
        $this->assertStringContainsString('INSERT INTO `ARTIKULUA`', $sql);
        $this->assertStringContainsString('INSERT INTO `LANGILEA`', $sql);
    }
}
