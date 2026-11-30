<?php

namespace Tests\Feature;

use Tests\TestCase;

class BukuTest extends TestCase
{
    public function test_homepage_remains_available(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    public function test_book_index_shows_all_four_books(): void
    {
        $this->get('/buku')
            ->assertOk()
            ->assertSee('BK001')
            ->assertSee('BK002')
            ->assertSee('BK003')
            ->assertSee('BK004')
            ->assertSee('Pemrograman Web Lanjutan');
    }

    public function test_book_index_filters_titles_case_insensitively_and_retains_query(): void
    {
        $this->get('/buku?cari=laravel')
            ->assertOk()
            ->assertSee('BK002')
            ->assertSee('value="laravel"', false)
            ->assertDontSee('BK001')
            ->assertDontSee('BK003')
            ->assertDontSee('BK004');
    }

    public function test_book_index_shows_empty_state_when_search_has_no_match(): void
    {
        $this->get('/buku?cari=TidakAda')
            ->assertOk()
            ->assertSee('Data buku tidak ditemukan.')
            ->assertDontSee('BK001')
            ->assertDontSee('BK004');
    }

    public function test_book_index_rejects_non_string_search_query(): void
    {
        $this->get('/buku?cari%5B%5D=Laravel')
            ->assertRedirect()
            ->assertSessionHasErrors('cari');
    }

    public function test_search_query_is_escaped_in_the_search_input(): void
    {
        $this->get('/buku?cari=%3Cscript%3Ealert%281%29%3C%2Fscript%3E')
            ->assertOk()
            ->assertSee('value="&lt;script&gt;alert(1)&lt;/script&gt;"', false)
            ->assertDontSee('<script>', false);
    }

    public function test_book_detail_shows_bk004(): void
    {
        $this->get('/buku/BK004')
            ->assertOk()
            ->assertSee('BK004')
            ->assertSee('Pemrograman Web Lanjutan');
    }

    public function test_unknown_book_returns_not_found(): void
    {
        $this->get('/buku/BK999')->assertNotFound();
    }
}
