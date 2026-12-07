<?php

namespace Tests\Feature;

use App\Models\TransaksiKas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MembuatSekolah;
use Tests\TestCase;

class DashboardIndikatorTest extends TestCase
{
    use MembuatSekolah, RefreshDatabase;

    private array $sekolah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sekolah = $this->buatSekolah();
    }

    public function test_bendahara_melihat_kartu_kas(): void
    {
        TransaksiKas::create([
            'id_kelas' => $this->sekolah['kelas']->id_kelas,
            'jenis' => 'pemasukan',
            'kategori' => 'iuran_rutin',
            'nominal' => 125000,
            'tanggal' => '2026-12-05',
            'dicatat_oleh' => $this->sekolah['bendahara']->id_user,
        ]);

        $this->actingAs($this->sekolah['bendahara'])
            ->get(route('siswa.beranda'))
            ->assertOk()
            ->assertSee('Kas Kelas')
            ->assertSee('Rp 125.000');
    }

    public function test_siswa_biasa_tidak_melihat_kartu_indikator_jabatan(): void
    {
        $this->actingAs($this->sekolah['anggota'])
            ->get(route('siswa.beranda'))
            ->assertOk()
            ->assertDontSee('Ringkasan Tugas')
            ->assertDontSee('Kas Kelas');
    }

    public function test_saldo_kas_mengabaikan_transaksi_dibatalkan(): void
    {
        TransaksiKas::create([
            'id_kelas' => $this->sekolah['kelas']->id_kelas,
            'jenis' => 'pemasukan',
            'kategori' => 'iuran_rutin',
            'nominal' => 50000,
            'tanggal' => '2026-12-05',
            'dicatat_oleh' => $this->sekolah['bendahara']->id_user,
        ]);

        TransaksiKas::create([
            'id_kelas' => $this->sekolah['kelas']->id_kelas,
            'jenis' => 'pemasukan',
            'kategori' => 'iuran_rutin',
            'nominal' => 99000,
            'tanggal' => '2026-12-06',
            'dicatat_oleh' => $this->sekolah['bendahara']->id_user,
            'is_batal' => true,
            'alasan_batal' => 'Salah input',
        ]);

        $this->actingAs($this->sekolah['bendahara'])
            ->get(route('siswa.beranda'))
            ->assertOk()
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 149.000');
    }
}
