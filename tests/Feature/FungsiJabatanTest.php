<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\PengurusKelas;
use App\Support\Akses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MembuatSekolah;
use Tests\TestCase;

class FungsiJabatanTest extends TestCase
{
    use MembuatSekolah, RefreshDatabase;

    private array $sekolah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sekolah = $this->buatSekolah();
    }

    public function test_wakil_ketua_bukan_ketua_dan_tidak_melihat_seluruh_kelas(): void
    {
        $jabatan = Jabatan::create([
            'nama_jabatan' => 'Wakil Ketua Kelas',
            'kode' => 'wakil_ketua_kelas',
            'fungsi' => 'Membantu ketua kelas.',
            'lingkup' => 'kelas',
        ]);

        PengurusKelas::create([
            'id_kelas' => $this->sekolah['kelas']->id_kelas,
            'id_siswa' => $this->sekolah['siswa'][2]->id_siswa,
            'id_jabatan' => $jabatan->id_jabatan,
        ]);

        $akses = app(Akses::class);
        $user = $this->sekolah['anggota'];

        $this->assertFalse($akses->isKetuaKelas($user, $this->sekolah['kelas']));
        $this->assertFalse($akses->isBendahara($user, $this->sekolah['kelas']));

        $terlihat = $akses->siswaTerlihat($user, $this->sekolah['kelas']);
        $this->assertNotNull($terlihat);
        $this->assertSame([$this->sekolah['siswa'][2]->id_siswa], $terlihat->all());
    }

    public function test_ketua_kelas_tetap_melihat_seluruh_kelas(): void
    {
        $akses = app(Akses::class);

        $this->assertTrue($akses->isKetuaKelas($this->sekolah['ketua'], $this->sekolah['kelas']));
        $this->assertNull($akses->siswaTerlihat($this->sekolah['ketua'], $this->sekolah['kelas']));
    }

    public function test_halaman_perangkat_menampilkan_fungsi_jabatan(): void
    {
        $this->actingAs($this->sekolah['ketua'])
            ->get(route('perangkat.index'))
            ->assertOk()
            ->assertSee('Fungsi Jabatan')
            ->assertSee('Mengoordinasikan kegiatan kelas dan memimpin rapat kelas.');

        $this->actingAs($this->sekolah['ketua'])
            ->get(route('perangkat.kelas', $this->sekolah['kelas']->id_kelas))
            ->assertOk()
            ->assertSee('Fungsi')
            ->assertSee('Mengoordinasikan kegiatan kelas dan memimpin rapat kelas.');
    }
}
