<?php

namespace Tests\Feature;

use App\Enums\EgoeraArtikulua;
use App\Models\Artikulua;
use App\Models\Aurkitzailea;
use App\Models\Mugimendua;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ArtikuluaFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_registering_article_generates_code_expiry_finder_movement_photo_and_matching_alert(): void
    {
        $this->actingAsRole('langile1');

        $photo = UploadedFile::fake()->image('kartera.jpg', 300, 200);

        $res = $this->post('/erregistroa', [
            'a_izena' => 'Kartera beltza larruzkoa',
            'id_kategoria' => 1,
            'a_deskribapena' => 'Txartelekin eta diru pixka batekin aurkitua',
            'sarrera_data' => '2026-05-10',
            'id_kokalekua' => 1,
            'iragankorra' => false,
            'aurkipen_lekua' => 'Portua',
            'aurk_izena' => 'Unai',
            'aurk_abizena' => 'Goikoetxea',
            'aurk_telefonoa' => '600111222',
            'aurk_emaila' => 'unai@bermeo.eus',
            'argazkia' => $photo,
        ]);

        $res->assertRedirect('/erregistroa');
        $res->assertSessionHas('toast_arrakasta');
        // Seed-ean erreklamazio irekia dago "Kartera beltza txartelekin..."
        $res->assertSessionHas('erreklamazio_bateragarriak');

        $art = Artikulua::find('G-008-26');
        $this->assertNotNull($art);
        $this->assertSame(EgoeraArtikulua::AURKITUA, $art->egoera);
        $this->assertSame('2028-05-09', $art->iraungitze_data->format('Y-m-d'));
        $this->assertNotNull($art->argazkia);
        $this->assertFileExists(config('galdutakoak.item_images_path').'/'.$art->argazkia);

        $this->assertDatabaseHas('AURKITZAILEA', [
            'id_artikulua' => 'G-008-26',
            'izena' => 'Unai',
            'aurkipen_lekua' => 'Portua',
        ]);
        $this->assertTrue(
            Mugimendua::where('id_artikulua', 'G-008-26')->exists()
        );
    }

    public function test_edit_and_delete_article_and_block_deleting_handed_over_item(): void
    {
        $this->actingAsRole('admin');

        $this->put('/inbentarioa/G-001-26', [
            'a_izena' => 'Kartera horia eguneratua',
            'a_deskribapena' => 'Deskribapen berria',
            'id_kategoria' => 1,
            'id_kokalekua' => 2,
        ])->assertRedirect('/inbentarioa');

        $this->assertDatabaseHas('ARTIKULUA', [
            'id_artikulua' => 'G-001-26',
            'a_izena' => 'Kartera horia eguneratua',
        ]);

        // G-007-26 emanaldia du -> ezin da ezabatu
        $this->delete('/inbentarioa/G-007-26')
            ->assertRedirect('/inbentarioa')
            ->assertSessionHas('toast_errorea');
        $this->assertDatabaseHas('ARTIKULUA', ['id_artikulua' => 'G-007-26']);

        // G-006-26 emanaldirik ez -> ezabatu daiteke
        $this->delete('/inbentarioa/G-006-26')
            ->assertRedirect('/inbentarioa')
            ->assertSessionHas('toast_arrakasta');
        $this->assertDatabaseMissing('ARTIKULUA', ['id_artikulua' => 'G-006-26']);
    }

    public function test_mariadb_trigger_blocks_changing_status_of_returned_item(): void
    {
        $this->expectException(QueryException::class);
        Artikulua::where('id_artikulua', 'G-007-26')->update(['egoera' => 'aurkitua']);
    }

    public function test_article_code_never_repeats_after_deletion_and_inventory_orders_by_code(): void
    {
        $this->actingAsRole('langile1');

        $basePayload = [
            'id_kategoria' => 1,
            'a_deskribapena' => 'Proba deskribapena',
            'sarrera_data' => '2099-01-15',
            'aurk_izena' => 'Proba',
            'aurk_abizena' => 'Erabiltzailea',
        ];

        $this->post('/erregistroa', array_merge($basePayload, ['a_izena' => 'Proba A']))->assertRedirect('/erregistroa');
        $this->post('/erregistroa', array_merge($basePayload, ['a_izena' => 'Proba B']))->assertRedirect('/erregistroa');

        $this->assertDatabaseHas('ARTIKULUA', ['id_artikulua' => 'G-001-99']);
        $this->assertDatabaseHas('ARTIKULUA', ['id_artikulua' => 'G-002-99']);

        $this->delete('/inbentarioa/G-001-99')->assertRedirect('/inbentarioa');
        $this->assertDatabaseMissing('ARTIKULUA', ['id_artikulua' => 'G-001-99']);

        // Ezabatu ondoren hurrengo kodea G-003-99 izan behar da (ez G-002-99)
        $this->post('/erregistroa', array_merge($basePayload, ['a_izena' => 'Proba C']))->assertRedirect('/erregistroa');
        $this->assertDatabaseHas('ARTIKULUA', ['id_artikulua' => 'G-003-99']);

        // Inbentarioak kodearen arabera goranzko ordenan (ORDER BY id_artikulua) itzuli behar du
        $res = $this->get('/inbentarioa')->assertOk();
        $ids = collect($res->viewData('artikuluak'))->pluck('id_artikulua')->all();
        $sorted = $ids;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $ids);
    }
}
