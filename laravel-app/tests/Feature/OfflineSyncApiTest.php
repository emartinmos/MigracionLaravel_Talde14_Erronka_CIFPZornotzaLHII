<?php

namespace Tests\Feature;

use App\Models\Artikulua;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OfflineSyncApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_snapshot_returns_expected_operational_datasets(): void
    {
        $this->actingAsRole('langile1');

        $res = $this->getJson('/api/offline/snapshot');
        $res->assertOk()
            ->assertJsonStructure([
                'synced_at',
                'user' => ['id', 'izena', 'rola'],
                'artikuluak',
                'kategoriak',
                'kokalekuak',
                'erreklamazioak',
                'mugimenduak',
            ]);

        $this->assertGreaterThanOrEqual(7, count($res->json('artikuluak')));
        $this->assertGreaterThanOrEqual(3, count($res->json('erreklamazioak')));
    }

    public function test_offline_sync_processes_batch_with_file_and_enforces_idempotency(): void
    {
        $this->actingAsRole('langile1');

        $uuidCreate = '11111111-2222-4333-8444-555555555555';
        $uuidConflict = 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee';

        $ops = [
            [
                'client_uuid' => $uuidCreate,
                'action' => 'artikulua.create',
                'payload' => [
                    'a_izena' => 'Eguzkitako betaurrekoak offline',
                    'id_kategoria' => 2,
                    'a_deskribapena' => 'Beltzak, estutxearekin',
                    'sarrera_data' => '2026-06-01',
                    'id_kokalekua' => 3,
                    'aurk_izena' => 'Maite',
                    'aurk_abizena' => 'Urrutia',
                ],
            ],
            [
                // Gatazka: G-007-26 dagoeneko bueltatuta dago -> failed, baina ez du batch osoa eteten
                'client_uuid' => $uuidConflict,
                'action' => 'emanaldia.create',
                'payload' => [
                    'id_artikulua' => 'G-007-26',
                    'hartzaile_mota' => 'pertsona',
                    'nan' => '12345678X',
                    'izena' => 'Jon',
                    'abizena' => 'Test',
                ],
            ],
        ];

        $photo = UploadedFile::fake()->image('offline_item.jpg', 200, 200);
        $sinadura = UploadedFile::fake()->create('offline_sig.pdf', 50, 'application/pdf');

        $res = $this->post('/api/offline/sync', [
            'operations' => json_encode($ops),
            "file_{$uuidCreate}_argazkia" => $photo,
            "file_{$uuidConflict}_sinadura" => $sinadura,
        ], ['Accept' => 'application/json']);

        $res->assertOk();
        $results = $res->json('results');

        $this->assertSame('synced', $results[0]['status']);
        $serverId = $results[0]['server_id'];
        $this->assertMatchesRegularExpression('/^G-\d{3}-26$/', $serverId);
        $this->assertNotNull(Artikulua::find($serverId));

        $this->assertSame('failed', $results[1]['status']);

        // Idempotentzia: client_uuid bera berriro bidalita ez du artikulu bikoizturik sortzen
        $countBefore = Artikulua::count();
        $retry = $this->postJson('/api/offline/sync', [
            'operations' => [$ops[0]],
        ]);
        $retry->assertOk();
        $this->assertTrue($retry->json('results.0.idempotent'));
        $this->assertSame($serverId, $retry->json('results.0.server_id'));
        $this->assertSame($countBefore, Artikulua::count());
    }
}
