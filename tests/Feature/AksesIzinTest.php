<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\PengurusKelas;
use App\Models\Rapat;
use App\Support\Akses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Support\MembuatSekolah;
use Tests\TestCase;

class AksesIzinTest extends TestCase
{
    use MembuatSekolah, RefreshDatabase;

    public function test_punya_izin_benar_untuk_tiga_kode_dan_null_tanpa_izin(): void
    {
        $sekolah = $this->buatSekolah();
        $akses = app(Akses::class);
        $kelas = $sekolah['kelas'];

        $this->assertTrue($akses->punyaIzin($sekolah['ketua'], 'ketua_kelas', $kelas));
        $this->assertTrue($akses->punyaIzin($sekolah['bendahara'], 'bendahara_kelas', $kelas));
        $this->assertTrue($akses->punyaIzin($sekolah['sekretaris'], 'sekretaris_kelas', $kelas));
        $this->assertFalse($akses->punyaIzin($sekolah['anggota'], 'ketua_kelas', $kelas));
    }

    public function test_jabatan_tanpa_kode_tidak_memberi_izin(): void
    {
        $sekolah = $this->buatSekolah();

        $jabatan = Jabatan::create([
            'nama_jabatan' => 'Seksi Kebersihan',
            'kode' => null,
            'lingkup' => 'kelas',
        ]);

        PengurusKelas::create([
            'id_kelas' => $sekolah['kelas']->id_kelas,
            'id_siswa' => $sekolah['siswa'][2]->id_siswa,
            'id_jabatan' => $jabatan->id_jabatan,
        ]);

        $this->assertFalse(app(Akses::class)->punyaIzin($sekolah['anggota'], 'ketua_kelas', $sekolah['kelas']));
    }

    public function test_gate_rapat_membedakan_ketua_dan_sekretaris(): void
    {
        $sekolah = $this->buatSekolah();

        $rapat = Rapat::create([
            'id_kelas' => $sekolah['kelas']->id_kelas,
            'judul' => 'Rapat Uji',
            'tanggal' => '2026-12-07',
            'jenis' => 'kelas',
            'dibuat_oleh' => $sekolah['ketua']->id_user,
        ]);

        $this->assertTrue(Gate::forUser($sekolah['ketua'])->allows('rapat.kelola', $sekolah['kelas']));
        $this->assertFalse(Gate::forUser($sekolah['ketua'])->allows('rapat.notulen', $sekolah['kelas']));
        $this->assertTrue(Gate::forUser($sekolah['sekretaris'])->allows('rapat.notulen', $sekolah['kelas']));
        $this->assertFalse(Gate::forUser($sekolah['sekretaris'])->allows('rapat.sahkan', $rapat));
        $this->assertTrue(Gate::forUser($sekolah['ketua'])->allows('rapat.sahkan', $rapat));
        $this->assertTrue(Gate::forUser($sekolah['anggota'])->allows('rapat.lihat', $rapat));
    }
}
