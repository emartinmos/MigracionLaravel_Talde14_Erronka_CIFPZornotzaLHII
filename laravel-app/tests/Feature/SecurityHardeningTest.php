<?php

namespace Tests\Feature;

use App\Models\Emanaldia;
use App\Models\Mugimendua;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_rate_limiter_locks_out_after_five_failed_attempts(): void
    {
        RateLimiter::clear('login:admin|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'erabiltzailea' => 'admin',
                'pasahitza' => 'pasahitza-okerra',
            ])->assertRedirect('/login');
        }

        // 6. saiakeran blokeatuta egon behar du (nahiz eta pasahitza zuzena izan)
        $res = $this->from('/login')->post('/login', [
            'erabiltzailea' => 'admin',
            'pasahitza' => '1234',
        ]);

        $res->assertRedirect('/login');
        $res->assertSessionHasErrors('erabiltzailea');
        $this->assertStringContainsString('Saio-saiakera gehiegi', session('errors')->first('erabiltzailea'));
        $this->assertGuest();

        RateLimiter::clear('login:admin|127.0.0.1');
    }

    public function test_offline_sync_rejects_oversized_batch_and_invalid_uploaded_mime(): void
    {
        $this->actingAsRole('langile1');

        // 51 eragiketako lotea -> 422
        $tooMany = [];
        for ($i = 0; $i < 51; $i++) {
            $tooMany[] = ['client_uuid' => "uuid-{$i}", 'action' => 'kategoria.create', 'payload' => ['izena' => 'x']];
        }
        $this->postJson('/api/offline/sync', ['operations' => $tooMany])
            ->assertStatus(422);

        // Fitxategi baliogabea (txt argazki gisa) -> failed
        $uuid = '99999999-1111-4222-8333-444444444444';
        $badFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');

        $res = $this->post('/api/offline/sync', [
            'operations' => json_encode([[
                'client_uuid' => $uuid,
                'action' => 'artikulua.create',
                'payload' => [
                    'a_izena' => 'Test fitxategi okerra',
                    'id_kategoria' => 1,
                    'a_deskribapena' => 'Deskribapena',
                    'aurk_izena' => 'Jon',
                    'aurk_abizena' => 'Test',
                ],
            ]]),
            "file_{$uuid}_argazkia" => $badFile,
        ], ['Accept' => 'application/json']);

        $res->assertOk();
        $this->assertSame('failed', $res->json('results.0.status'));
    }

    public function test_audit_csv_neutralizes_spreadsheet_formula_injection(): void
    {
        $this->actingAsRole('admin');

        Mugimendua::create([
            'mota' => 'sarrera',
            'deskribapena' => '=HYPERLINK("http://example.invalid","click")',
            'id_artikulua' => 'G-001-26',
            'id_langile' => 1,
        ]);

        $csv = $this->get('/admin/auditoria/csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
    }

    public function test_signature_download_sets_attachment_nosniff_and_sandbox_csp(): void
    {
        $this->actingAsRole('langile1');

        $sinadura = UploadedFile::fake()->create('sinadura.pdf', 50, 'application/pdf');
        $this->post('/emanaldia', [
            'id_artikulua' => 'G-001-26',
            'hartzaile_mota' => 'pertsona',
            'nan' => '11111111A',
            'izena' => 'RAMON',
            'abizena' => 'INFANTE',
            'sinadura' => $sinadura,
        ])->assertRedirect();

        $em = Emanaldia::where('id_artikulua', 'G-001-26')->firstOrFail();
        $dl = $this->get('/sinadurak/'.$em->dokumentu_bidea);

        $dl->assertOk();
        $dl->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('attachment;', (string) $dl->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', (string) $dl->headers->get('Content-Security-Policy'));
    }

    public function test_employee_creation_enforces_strong_password_policy(): void
    {
        $this->actingAsRole('admin');

        // Pasahitz ahula (4 karaktere) -> errorea
        $this->from('/admin/langileak')->post('/admin/langileak', [
            'izena' => 'Test',
            'abizena' => 'Ahula',
            'erabiltzailea' => 'testahula',
            'id_rola' => 2,
            'pasahitza' => '1234',
            'pasahitza_confirmation' => '1234',
        ])->assertSessionHasErrors('pasahitza');

        // Pasahitz sendoa (10+ karaktere, letrak + zenbakiak) -> OK
        $this->from('/admin/langileak')->post('/admin/langileak', [
            'izena' => 'Test',
            'abizena' => 'Sendoa',
            'erabiltzailea' => 'testsendoa',
            'id_rola' => 2,
            'pasahitza' => 'Bermeo2026Seguru',
            'pasahitza_confirmation' => 'Bermeo2026Seguru',
        ])->assertRedirect('/admin/langileak')->assertSessionHas('toast_arrakasta');
    }

    public function test_untrusted_proxy_cannot_spoof_client_ip_for_login_rate_limiter(): void
    {
        RateLimiter::clear('login:admin|198.51.100.10');

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
                ->withHeaders(['X-Forwarded-For' => "203.0.113.{$i}"])
                ->from('/login')
                ->post('/login', [
                    'erabiltzailea' => 'admin',
                    'pasahitza' => 'pasahitza-okerra',
                ])->assertRedirect('/login');
        }

        // 6. saiakeran X-Forwarded-For desberdina bidalita ere blokeatuta egon behar du
        $res = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.99'])
            ->from('/login')
            ->post('/login', [
                'erabiltzailea' => 'admin',
                'pasahitza' => '1234',
            ]);

        $res->assertRedirect('/login');
        $res->assertSessionHasErrors('erabiltzailea');
        $this->assertStringContainsString('Saio-saiakera gehiegi', session('errors')->first('erabiltzailea'));
        $this->assertGuest();

        RateLimiter::clear('login:admin|198.51.100.10');
    }
}
