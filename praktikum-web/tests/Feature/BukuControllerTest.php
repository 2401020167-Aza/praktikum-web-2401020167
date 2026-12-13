<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BukuControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_remains_available(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_index_lists_books_with_their_categories(): void
    {
        $this->authenticate();
        $kategori = $this->createKategori();
        $kategori->bukus()->create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
        ]);

        $this->get(route('buku.index'))
            ->assertOk()
            ->assertSee('BK001')
            ->assertSee('Dasar PHP')
            ->assertSee('Pemrograman')
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false);

        $this->assertCount(1, $kategori->bukus);
    }

    public function test_create_form_contains_csrf_token_and_categories(): void
    {
        $this->authenticate();
        $this->createKategori();

        $this->get(route('buku.create'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="kategori_id"', false)
            ->assertSee('Pemrograman');
    }

    public function test_store_creates_a_book_and_redirects_to_index(): void
    {
        $this->authenticate();
        $kategori = $this->createKategori();

        $this->post(route('buku.store'), [
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $kategori->id,
        ])
            ->assertRedirect(route('buku.index'))
            ->assertSessionHas('status', 'Buku ditambahkan.');

        $this->assertDatabaseHas('bukus', [
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $kategori->id,
        ]);
    }

    public function test_store_requires_all_fields_and_an_existing_category(): void
    {
        $this->authenticate();
        $this->post(route('buku.store'), [
            'kode' => '',
            'judul' => '',
            'kategori_id' => 999,
        ])->assertSessionHasErrors(['kode', 'judul', 'kategori_id']);

        $this->assertDatabaseCount('bukus', 0);
    }

    public function test_store_rejects_duplicate_book_codes(): void
    {
        $this->authenticate();
        $kategori = $this->createKategori();
        $this->createBuku($kategori);

        $this->post(route('buku.store'), [
            'kode' => 'BK001',
            'judul' => 'Buku Duplikat',
            'kategori_id' => $kategori->id,
        ])->assertSessionHasErrors('kode');

        $this->assertDatabaseCount('bukus', 1);
    }

    public function test_store_rejects_values_over_column_limits(): void
    {
        $this->authenticate();
        $kategori = $this->createKategori();

        $this->post(route('buku.store'), [
            'kode' => str_repeat('K', 11),
            'judul' => str_repeat('J', 256),
            'kategori_id' => $kategori->id,
        ])->assertSessionHasErrors(['kode', 'judul']);

        $this->assertDatabaseCount('bukus', 0);
    }

    public function test_edit_form_contains_csrf_token_and_put_override(): void
    {
        $this->authenticate();
        $buku = $this->createBuku($this->createKategori());

        $this->get(route('buku.edit', $buku))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_update_accepts_the_current_code_and_updates_book_details(): void
    {
        $this->authenticate();
        $kategoriAwal = $this->createKategori();
        $kategoriBaru = $this->createKategori('Basis Data');
        $buku = $this->createBuku($kategoriAwal);

        $this->put(route('buku.update', $buku), [
            'kode' => 'BK001',
            'judul' => 'PHP dan Basis Data',
            'kategori_id' => $kategoriBaru->id,
        ])
            ->assertRedirect(route('buku.index'))
            ->assertSessionHas('status', 'Buku diperbarui.');

        $this->assertDatabaseHas('bukus', [
            'id' => $buku->id,
            'kode' => 'BK001',
            'judul' => 'PHP dan Basis Data',
            'kategori_id' => $kategoriBaru->id,
        ]);
    }

    public function test_update_rejects_a_code_used_by_another_book(): void
    {
        $this->authenticate();
        $kategori = $this->createKategori();
        $this->createBuku($kategori, 'BK001');
        $buku = $this->createBuku($kategori, 'BK002', 'Laravel Dasar');

        $this->put(route('buku.update', $buku), [
            'kode' => 'BK001',
            'judul' => 'Laravel Dasar',
            'kategori_id' => $kategori->id,
        ])->assertSessionHasErrors('kode');

        $this->assertDatabaseHas('bukus', [
            'id' => $buku->id,
            'kode' => 'BK002',
        ]);
    }

    public function test_destroy_removes_a_book(): void
    {
        $this->authenticate();
        $buku = $this->createBuku($this->createKategori());

        $this->delete(route('buku.destroy', $buku))
            ->assertRedirect(route('buku.index'))
            ->assertSessionHas('status', 'Buku dihapus.');

        $this->assertDatabaseMissing('bukus', ['id' => $buku->id]);
    }

    public function test_seeders_can_be_run_more_than_once(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('kategoris', 2);
        $this->assertDatabaseCount('bukus', 2);
        $this->assertDatabaseHas('bukus', [
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
        ]);
    }

    public function test_index_escapes_html_tags_in_book_titles(): void
    {
        $this->authenticate();
        $kategori = $this->createKategori();
        $this->createBuku($kategori, 'BK003', '<b>Uji</b>');

        $this->get(route('buku.index'))
            ->assertOk()
            ->assertSee('&lt;b&gt;Uji&lt;/b&gt;', false)
            ->assertDontSee('<b>Uji</b>', false);
    }

    public function test_book_detail_route_is_not_available(): void
    {
        $this->get('/buku/1')->assertMethodNotAllowed();
    }

    private function createKategori(string $nama = 'Pemrograman'): Kategori
    {
        return Kategori::create(['nama' => $nama]);
    }

    private function authenticate(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    private function createBuku(
        Kategori $kategori,
        string $kode = 'BK001',
        string $judul = 'Dasar PHP',
    ): Buku {
        return Buku::create([
            'kode' => $kode,
            'judul' => $judul,
            'kategori_id' => $kategori->id,
        ]);
    }
}
