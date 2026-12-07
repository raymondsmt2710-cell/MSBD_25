<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\PengurusKelas;
use App\Support\Akses;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
