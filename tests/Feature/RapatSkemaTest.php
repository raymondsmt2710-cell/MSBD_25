<?php

namespace Tests\Feature;

use App\Enums\JenisRapat;
use App\Enums\StatusPresensiRapat;
use App\Enums\StatusRapat;
use App\Models\Rapat;
use App\Models\RapatPresensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\MembuatSekolah;
use Tests\TestCase;

class RapatSkemaTest extends TestCase
{
    use MembuatSekolah, RefreshDatabase;

    public function test_rapat_baru_default_draft_dan_punya_relasi(): void
    {
        $sekolah = $this->buatSekolah();

        $rapat = Rapat::create([
            'id_kelas' => $sekolah['kelas']->id_kelas,
            'judul' => 'Rapat Evaluasi',
            'tanggal' => '2026-12-07',
            'jenis' => JenisRapat::Kelas,
            'dibuat_oleh' => $sekolah['ketua']->id_user,
        ]);

        $segar = $rapat->fresh();

        $this->assertSame(StatusRapat::Draft, $segar->status);
        $this->assertSame('id_rapat', $segar->getRouteKeyName());
        $this->assertSame($sekolah['kelas']->id_kelas, $segar->kelas->id_kelas);
        $this->assertSame($sekolah['ketua']->id_user, $segar->pembuat->id_user);
        $this->assertCount(0, $segar->presensi);
    }

    public function test_presensi_rapat_terhubung_ke_rapat_dan_siswa(): void
    {
        $sekolah = $this->buatSekolah();

        $rapat = Rapat::create([
            'id_kelas' => $sekolah['kelas']->id_kelas,
            'judul' => 'Rapat Mingguan',
            'tanggal' => '2026-12-07',
            'jenis' => JenisRapat::Kelas,
            'dibuat_oleh' => $sekolah['ketua']->id_user,
        ]);

        RapatPresensi::create([
            'id_rapat' => $rapat->id_rapat,
            'id_siswa' => $sekolah['siswa'][0]->id_siswa,
            'status' => StatusPresensiRapat::Hadir,
            'dicatat_oleh' => $sekolah['ketua']->id_user,
        ]);

        $this->assertCount(1, $rapat->fresh()->presensi);
        $this->assertSame(StatusPresensiRapat::Hadir, $rapat->fresh()->presensi->first()->status);
    }
}
