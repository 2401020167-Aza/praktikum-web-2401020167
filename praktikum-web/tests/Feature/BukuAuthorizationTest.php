<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class BukuAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_defaults_to_pembaca_and_role_is_not_mass_assignable(): void
    {
        $user = User::create([
            'name' => 'Pengguna Baru',
            'email' => 'pengguna@example.test',
            'password' => 'temporary-password',
            'role' => 'admin',
        ]);

        $user->refresh();

        $this->assertSame('pembaca', $user->role);
        $this->assertFalse($user->isAdmin());
    }

    public function test_kelola_buku_gate_only_allows_admin_role(): void
    {
        $admin = User::factory()->admin()->create();
        $pembaca = User::factory()->pembaca()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('kelola-buku'));
        $this->assertFalse(Gate::forUser($pembaca)->allows('kelola-buku'));
    }

    public function test_admin_sees_book_list_and_write_controls(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Mahasiswa Praktikum']);
        $this->createSampleBuku();

        $this->actingAs($admin)
            ->get(route('buku.index'))
            ->assertOk()
            ->assertSee('Mahasiswa Praktikum (admin)')
            ->assertSee('BK001')
            ->assertSee('Tambah Buku')
            ->assertSee('Aksi')
            ->assertSee('Ubah')
            ->assertSee('Hapus');
    }

    public function test_pembaca_sees_book_list_without_write_controls(): void
    {
        $pembaca = User::factory()->pembaca()->create(['name' => 'Pembaca Uji']);
        $this->createSampleBuku();

        $this->actingAs($pembaca)
            ->get(route('buku.index'))
            ->assertOk()
            ->assertSee('Pembaca Uji (pembaca)')
            ->assertSee('BK001')
            ->assertSee('Dasar PHP')
            ->assertDontSee('Tambah Buku')
            ->assertDontSee('<th>Aksi</th>', false)
            ->assertDontSee('Ubah')
            ->assertDontSee('name="_method" value="DELETE"', false);
    }

    public function test_pembaca_receives_forbidden_for_every_book_write_route(): void
    {
        $pembaca = User::factory()->pembaca()->create();
        $buku = $this->createSampleBuku();

        $payload = [
            'kode' => 'BK009',
            'judul' => 'Buku Ditolak',
            'kategori_id' => $buku->kategori_id,
        ];

        $this->actingAs($pembaca);

        $this->get(route('buku.create'))->assertForbidden();
        $this->post(route('buku.store'), $payload)->assertForbidden();
        $this->get(route('buku.edit', $buku))->assertForbidden();
        $this->put(route('buku.update', $buku), $payload)->assertForbidden();
        $this->delete(route('buku.destroy', $buku))->assertForbidden();

        $this->assertDatabaseCount('bukus', 1);
        $this->assertDatabaseHas('bukus', [
            'id' => $buku->id,
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
        ]);
    }

    private function createSampleBuku(): Buku
    {
        $kategori = Kategori::create(['nama' => 'Pemrograman']);

        return $kategori->bukus()->create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
        ]);
    }
}
