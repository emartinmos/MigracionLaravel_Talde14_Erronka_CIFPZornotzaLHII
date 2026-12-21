<?php

namespace Tests\Feature;

use App\Enums\EgoeraArtikulua;
use App\Enums\EgoeraErreklamazioa;
use App\Models\Artikulua;
use App\Models\Emanaldia;
use App\Models\Erreklamazioa;
use App\Models\Mugimendua;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmanaldiaFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_formalizing_person_handover_fires_mariadb_triggers_and_closes_claim(): void
    {
        $this->actingAsRole('langile1');

        $sinadura = UploadedFile::fake()->create('sinadura.pdf', 120, 'application/pdf');

        $res = $this->post('/emanaldia', [
            'id_artikulua' => 'G-001-26',
            'erreklamazio_id' => 1,
            'hartzaile_mota' => 'pertsona',
            'nan' => '11111111A',
            'izena' => 'RAMON',
            'abizena' => 'INFANTE',
            'telefonoa' => '688729149',
            'emaila' => 'ramon.infante@email.com',
            'helbidea' => 'Lamera 10',
            'oharrak' => 'NAN egiaztatua',
            'sinadura' => $sinadura,
        ]);

        $res->assertRedirect('/erreklamazioak');
        $res->assertSessionHas('toast_arrakasta');

        // Trigger trg_emanaldia_eguneratu_artikulua egiaztatu
        $art = Artikulua::find('G-001-26');
        $this->assertSame(EgoeraArtikulua::BUELTATUA, $art->egoera);

        // Erreklamazioa ebatzita geratu da
        $err = Erreklamazioa::find(1);
        $this->assertSame(EgoeraErreklamazioa::EBATZITA, $err->errek_egoera);

        // Sinadura fitxategia gordeta + babestutako ruta 200 OK
        $emanaldia = Emanaldia::where('id_artikulua', 'G-001-26')->firstOrFail();
        $this->assertNotNull($emanaldia->dokumentu_bidea);
        $this->get('/sinadurak/'.$emanaldia->dokumentu_bidea)->assertOk();

        // Trigger trg_historial_estado_artikulua + mugimendu esplizitua
        $this->assertGreaterThanOrEqual(
            2,
            Mugimendua::where('id_artikulua', 'G-001-26')->count()
        );
    }

    public function test_formalizing_organization_handover_creates_erakundea(): void
    {
        $this->actingAsRole('admin');

        $sinadura = UploadedFile::fake()->image('sinadura.png', 200, 100);

        $res = $this->post('/emanaldia', [
            'id_artikulua' => 'G-002-26',
            'hartzaile_mota' => 'erakundea',
            'ift' => 'G48001234',
            'izen_ofiziala' => 'Gurutze Gorria Bermeo',
            'telefonoa' => '946180000',
            'emaila' => 'bermeo@cruzroja.es',
            'helbidea' => 'Nardiz tar Jon 4',
            'sinadura' => $sinadura,
        ]);

        $res->assertRedirect('/emanaldia');
        $this->assertDatabaseHas('ERAKUNDEA', [
            'ift' => 'G48001234',
            'izen_ofiziala' => 'Gurutze Gorria Bermeo',
        ]);
        $this->assertSame(EgoeraArtikulua::BUELTATUA, Artikulua::find('G-002-26')->egoera);
    }

    public function test_handover_requires_signature_file(): void
    {
        $this->actingAsRole('langile1');

        $res = $this->from('/emanaldia')->post('/emanaldia', [
            'id_artikulua' => 'G-003-26',
            'hartzaile_mota' => 'pertsona',
            'nan' => '99999999Z',
            'izena' => 'Ane',
            'abizena' => 'Lasa',
        ]);

        $res->assertSessionHasErrors('sinadura');
    }
}
