<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_succeeds_with_original_jbcrypt_2a_hashes(): void
    {
        foreach (['admin', 'langile1', 'ikusle1'] as $username) {
            $res = $this->post('/login', [
                'erabiltzailea' => $username,
                'pasahitza' => '1234',
            ]);

            $res->assertRedirect('/panela');
            $this->assertAuthenticated();
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_login_rejects_wrong_password(): void
    {
        $res = $this->from('/login')->post('/login', [
            'erabiltzailea' => 'admin',
            'pasahitza' => 'okerra',
        ]);

        $res->assertRedirect('/login');
        $res->assertSessionHasErrors('erabiltzailea');
        $this->assertGuest();
    }

    public function test_role_permission_matrix_for_admin_langilea_and_ikuslea(): void
    {
        // 1. Ikuslea: sarbide mugatua
        $this->actingAsRole('ikusle1');
        $this->get('/panela')->assertOk();
        $this->get('/inbentarioa')->assertOk();
        $this->get('/erregistroa')->assertOk();
        $this->get('/erreklamazioak')->assertForbidden();
        $this->get('/emanaldia')->assertForbidden();
        $this->get('/galdu-dabenak')->assertForbidden();
        $this->get('/inbentarioa/G-001-26/editatu')->assertForbidden();
        $this->delete('/inbentarioa/G-001-26')->assertForbidden();
        $this->post('/inbentarioa/xml/export')->assertForbidden();
        $this->post('/inbentarioa/xml/import')->assertForbidden();
        $this->get('/admin')->assertForbidden();

        // 2. Langilea: operatibo osoa, baina admin debekatuta
        $this->actingAsRole('langile1');
        $this->get('/panela')->assertOk();
        $this->get('/inbentarioa')->assertOk();
        $this->get('/inbentarioa/G-001-26/editatu')->assertOk();
        $this->get('/erreklamazioak')->assertOk();
        $this->get('/emanaldia')->assertOk();
        $this->get('/galdu-dabenak')->assertOk();
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/langileak')->assertForbidden();

        // 3. Administratzailea: sarbide osoa
        $this->actingAsRole('admin');
        $this->get('/admin')->assertOk();
        $this->get('/admin/langileak')->assertOk();
        $this->get('/admin/kategoriak')->assertOk();
        $this->get('/admin/kokalekuak')->assertOk();
        $this->get('/admin/auditoria')->assertOk();
        $this->get('/admin/iraungitakoak')->assertOk();

        // Administratzaileak ezin du bere burua ezabatu
        $this->delete('/admin/langileak/1')
            ->assertRedirect('/admin/langileak')
            ->assertSessionHas('toast_errorea', 'Ezin duzu zeure burua ezabatu.');
        $this->assertDatabaseHas('LANGILEA', ['id_langile' => 1]);
    }
}
