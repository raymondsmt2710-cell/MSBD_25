<?php

namespace Tests\Feature\Organisasi;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Wali kelas boleh mencabut jabatan pengurus kelas di kelas yang ia walikan.
 */
class CabutJabatanKelasTest extends TestCase
{
    use DatabaseTruncation;
    use OrganisasiTestSupport;

    private function pengurusKelas(int $idKelas): \Illuminate\Support\Collection
    {
        return DB::connection('mysql')->table('pengurus_kelas')
            ->where('id_kelas', $idKelas)
            ->get();
    }

    public function test_wali_kelas_bisa_mencabut_jabatan_di_kelasnya(): void
    {
        $d = $this->seedPerangkat();

        $this->assertSame(2, $this->pengurusKelas($d['id_kelas'])->count());

        $this->actingAs($this->userDari($d['id_wali_user']))
            ->delete(route('perangkat.kelola.kelas.cabut', [
                'id' => $d['id_kelas'],
                'idPengurus' => $this->pengurusKelas($d['id_kelas'])->first()->id_pengurus_kelas,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, $this->pengurusKelas($d['id_kelas'])->count());
    }

    public function test_guru_lain_tidak_bisa_mencabut_jabatan_kelas_orang(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_guru_lain_user']))
            ->delete(route('perangkat.kelola.kelas.cabut', [
                'id' => $d['id_kelas'],
                'idPengurus' => $this->pengurusKelas($d['id_kelas'])->first()->id_pengurus_kelas,
            ]))
            ->assertForbidden();

        $this->assertSame(2, $this->pengurusKelas($d['id_kelas'])->count());
    }

    public function test_siswa_tidak_bisa_mencabut_jabatan(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_siswa_user'][0]))
            ->delete(route('perangkat.kelola.kelas.cabut', [
                'id' => $d['id_kelas'],
                'idPengurus' => $this->pengurusKelas($d['id_kelas'])->first()->id_pengurus_kelas,
            ]))
            ->assertForbidden();

        $this->assertSame(2, $this->pengurusKelas($d['id_kelas'])->count());
    }

    public function test_admin_bisa_mencabut_jabatan(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_admin']))
            ->delete(route('perangkat.kelola.kelas.cabut', [
                'id' => $d['id_kelas'],
                'idPengurus' => $this->pengurusKelas($d['id_kelas'])->first()->id_pengurus_kelas,
            ]))
            ->assertRedirect();

        $this->assertSame(1, $this->pengurusKelas($d['id_kelas'])->count());
    }

    public function test_pengurus_dari_kelas_lain_tidak_bisa_dicabut_lewat_kelas_ini(): void
    {
        $d = $this->seedPerangkat();

        // Pengurus milik kelas lain tidak boleh dihapus lewat rute kelas ini.
        $idKelasLain = DB::connection('mysql')->table('kelas')->insertGetId([
            'id_tahun_ajaran' => $d['id_tahun_ajaran'],
            'nama_kelas' => 'XI Lain',
            'tingkat' => 11,
            'jurusan' => 'IPA',
        ]);

        // Trigger DB mewajibkan pemegang jabatan adalah anggota kelas tersebut.
        DB::connection('mysql')->table('anggota_kelas')->insert([
            'id_kelas' => $idKelasLain,
            'id_siswa' => $d['id_siswa'][3],
            'no_absen' => 1,
        ]);

        $idPengurusLain = DB::connection('mysql')->table('pengurus_kelas')->insertGetId([
            'id_kelas' => $idKelasLain,
            'id_siswa' => $d['id_siswa'][3],
            'id_jabatan' => $d['id_jabatan_kelas'][0],
        ]);

        $this->actingAs($this->userDari($d['id_wali_user']))
            ->delete(route('perangkat.kelola.kelas.cabut', [
                'id' => $d['id_kelas'],
                'idPengurus' => $idPengurusLain,
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('pengurus_kelas', ['id_pengurus_kelas' => $idPengurusLain]);
    }

    public function test_halaman_kelola_kelas_menampilkan_tombol_cabut(): void
    {
        $d = $this->seedPerangkat();

        $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.kelola.kelas', $d['id_kelas']))
            ->assertOk()
            ->assertSee('Cabut');
    }
}
