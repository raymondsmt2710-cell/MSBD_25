<?php

namespace Tests\Feature\Organisasi;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

/**
 * Halaman /perangkat harus punya jalan masuk ke halaman kelola pengurus,
 * supaya wali kelas bisa menemukan fitur cabut jabatan tanpa mengetik URL.
 */
class TombolKelolaPerangkatTest extends TestCase
{
    use DatabaseTruncation;
    use OrganisasiTestSupport;

    public function test_wali_kelas_melihat_tombol_kelola_pengurus(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.index'))
            ->assertOk()
            ->assertSee('Kelola Pengurus')
            ->assertSee(route('perangkat.kelola.index'), false);
    }

    public function test_guru_lain_tidak_melihat_tombol_kelola_pengurus(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_guru_lain_user']))
            ->get(route('perangkat.index'))
            ->assertOk()
            ->assertDontSee('Kelola Pengurus');
    }

    public function test_siswa_tidak_melihat_tombol_kelola_pengurus(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_siswa_user'][0]))
            ->get(route('perangkat.index'))
            ->assertOk()
            ->assertDontSee('Kelola Pengurus');
    }

    public function test_admin_melihat_tombol_kelola_pengurus(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_admin']))
            ->get(route('perangkat.index'))
            ->assertOk()
            ->assertSee('Kelola Pengurus');
    }

    public function test_halaman_detail_kelas_wali_punya_tombol_kelola(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.kelas', $d['id_kelas']))
            ->assertOk()
            ->assertSee('Kelola Pengurus')
            ->assertSee(route('perangkat.kelola.kelas', $d['id_kelas']), false);
    }

    public function test_halaman_detail_kelas_siswa_tanpa_tombol_kelola(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_siswa_user'][0]))
            ->get(route('perangkat.kelas', $d['id_kelas']))
            ->assertOk()
            ->assertDontSee('Kelola Pengurus');
    }
}
