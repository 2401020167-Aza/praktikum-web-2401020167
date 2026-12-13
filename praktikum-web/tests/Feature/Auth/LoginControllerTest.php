<?php

namespace Tests\Feature\Auth;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_form_contains_csrf_and_a_password_field(): void
    {
        $this->get(route('login'))
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('type="password" name="password"', false);
    }

    public function test_guest_is_redirected_from_every_book_resource_route(): void
    {
        $kategori = Kategori::create(['nama' => 'Pemrograman']);
        $buku = $kategori->bukus()->create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
        ]);
        $data = [
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $kategori->id,
        ];

        $this->get(route('buku.index'))->assertRedirect(route('login'));
        $this->get(route('buku.create'))->assertRedirect(route('login'));
        $this->post(route('buku.store'), $data)->assertRedirect(route('login'));
        $this->get(route('buku.edit', $buku))->assertRedirect(route('login'));
        $this->put(route('buku.update', $buku), $data)->assertRedirect(route('login'));
        $this->delete(route('buku.destroy', $buku))->assertRedirect(route('login'));

        $this->assertModelExists($buku);
    }

    public function test_login_requires_an_email_and_password(): void
    {
        $this->post(route('login.proses'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_rejects_an_invalid_email_address(): void
    {
        $this->post(route('login.proses'), [
            'email' => 'not-an-email',
            'password' => 'temporary-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_wrong_password_shows_generic_error_and_retains_only_email(): void
    {
        $user = User::factory()->create(['email' => 'mahasiswa@example.test']);

        $response = $this->from(route('login'))->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.'])
            ->assertSessionHas('_old_input', ['email' => $user->email]);
        $this->assertGuest();
    }

    public function test_valid_login_authenticates_user_and_regenerates_session(): void
    {
        $user = User::factory()->create(['email' => 'mahasiswa@example.test']);

        $this->get(route('buku.index'))->assertRedirect(route('login'));
        $sessionIdBeforeLogin = session()->getId();

        $this->post(route('login.proses'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('buku.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());
    }

    public function test_authenticated_user_sees_books_and_a_csrf_protected_logout_form(): void
    {
        $user = User::factory()->admin()->create(['name' => 'Mahasiswa Praktikum']);
        $kategori = Kategori::create(['nama' => 'Pemrograman']);
        $kategori->bukus()->create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
        ]);

        $this->actingAs($user)
            ->get(route('buku.index'))
            ->assertSee('Mahasiswa Praktikum (admin)')
            ->assertSee('BK001')
            ->assertSee('name="_token"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_logout_invalidates_authentication_and_protected_access(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('buku.index'))->assertRedirect(route('login'));
    }

    public function test_user_password_is_stored_as_a_hash(): void
    {
        $user = User::factory()->create(['password' => 'temporary-password']);

        $this->assertTrue(Hash::check('temporary-password', $user->password));
        $this->assertNotSame('temporary-password', $user->password);
    }

    public function test_login_is_rate_limited_by_email_and_ip(): void
    {
        $email = 'mahasiswa@example.test';
        User::factory()->create(['email' => $email]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.proses'), [
                    'email' => $email,
                    'password' => 'wrong-password',
                ])
                ->assertRedirect(route('login'));
        }

        $this->from(route('login'))
            ->post(route('login.proses'), [
                'email' => $email,
                'password' => 'wrong-password',
            ])
            ->assertTooManyRequests();
    }
}
