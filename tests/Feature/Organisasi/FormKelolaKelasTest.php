<?php

namespace Tests\Feature\Organisasi;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Halaman atur pengurus kelas tidak boleh memakai form bersarang: HTML
 * memindahkan form dalam ke luar induknya, sehingga tombol Cabut menempel
 * pada form Simpan dan mengirim POST ke route yang salah.
 */
class FormKelolaKelasTest extends TestCase
{
    use DatabaseTruncation;
    use OrganisasiTestSupport;

    private function html(int $idKelas): string
    {
        return $this->actingAs($this->userDari($this->seedPerangkat()['id_wali_user']))
            ->get(route('perangkat.kelola.kelas', $idKelas))
            ->assertOk()
            ->getContent();
    }

    public function test_tidak_ada_form_bersarang(): void
    {
        $d = $this->seedPerangkat();

        $html = $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.kelola.kelas', $d['id_kelas']))
            ->assertOk()
            ->getContent();

        // Buang <form ...> dan </form>, lalu pastikan tidak ada form yang dibuka
        // sebelum form sebelumnya ditutup.
        preg_match_all('/<form\b|<\/form>/i', $html, $m);

        $kedalaman = 0;
        $maksimal = 0;

        foreach ($m[0] as $tag) {
            $kedalaman += str_starts_with(strtolower($tag), '</') ? -1 : 1;
            $maksimal = max($maksimal, $kedalaman);
        }

        $this->assertSame(1, $maksimal, 'Ada <form> bersarang; HTML tidak mengizinkannya.');
        $this->assertSame(0, $kedalaman, 'Jumlah <form> dan </form> tidak seimbang.');
    }

    public function test_setiap_tombol_cabut_punya_form_cabut_sendiri(): void
    {
        $d = $this->seedPerangkat();

        $html = $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.kelola.kelas', $d['id_kelas']))
            ->assertOk()
            ->getContent();

        // Jumlah form cabut harus sama dengan jumlah pengurus yang terdaftar.
        $jumlahPengurus = DB::connection('mysql')->table('pengurus_kelas')
            ->where('id_kelas', $d['id_kelas'])->count();

        $jumlahFormCabut = preg_match_all(
            '/action="[^"]*\/kelola\/perangkat\/kelas\/\d+\/pengurus\/\d+"/',
            $html
        );

        $this->assertSame($jumlahPengurus, $jumlahFormCabut);
    }

    public function test_tombol_simpan_berada_di_form_simpan(): void
    {
        $d = $this->seedPerangkat();

        $html = $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.kelola.kelas', $d['id_kelas']))
            ->assertOk()
            ->getContent();

        // Ambil isi form simpan saja, lalu pastikan tombolnya ada di sana.
        preg_match(
            '/<form[^>]*action="[^"]*\/kelola\/perangkat\/kelas\/\d+"[^>]*>(.*?)<\/form>/s',
            $html,
            $cocok
        );

        $this->assertNotEmpty($cocok, 'Form simpan pengurus tidak ditemukan.');
        $this->assertStringContainsString('Simpan Pengurus', $cocok[1]);
        $this->assertStringContainsString('name="pengurus[', $cocok[1]);
    }

    public function test_siswa_yang_sudah_jadi_pengurus_tidak_muncul_di_jabatan_lain(): void
    {
        $d = $this->seedPerangkat();

        // seedPerangkat menempatkan siswa[0] sebagai Ketua dan siswa[1] sebagai Wakil.
        $html = $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.kelola.kelas', $d['id_kelas']))
            ->assertOk()
            ->getContent();

        // Jabatan ke-3 (Sekretaris) dan ke-4 (Bendahara) belum terisi.
        // Nama pemegang jabatan lain tidak boleh muncul sebagai pilihan di sana.
        preg_match_all('/<select[^>]*name="pengurus\[(\d+)\]"[^>]*>(.*?)<\/select>/s', $html, $sel, PREG_SET_ORDER);

        $this->assertNotEmpty($sel);

        $idKetua = $d['id_jabatan_kelas'][0];
        $idWakil = $d['id_jabatan_kelas'][1];
        $idSekretaris = $d['id_jabatan_kelas'][2];

        $namaKetua = DB::connection('mysql')->table('siswa')->where('id_siswa', $d['id_siswa'][0])->value('nama_siswa');
        $namaWakil = DB::connection('mysql')->table('siswa')->where('id_siswa', $d['id_siswa'][1])->value('nama_siswa');

        foreach ($sel as [$utuh, $idJabatan, $isi]) {
            if ((int) $idJabatan === $idSekretaris) {
                $this->assertStringNotContainsString($namaKetua, $isi, 'Pemegang jabatan lain masih muncul sebagai pilihan.');
                $this->assertStringNotContainsString($namaWakil, $isi, 'Pemegang jabatan lain masih muncul sebagai pilihan.');
            }
        }

        $this->assertNotSame($idKetua, $idWakil);
    }

    public function test_siswa_pemegang_jabatan_tetap_terpilih_di_jabatannya_sendiri(): void
    {
        $d = $this->seedPerangkat();

        $html = $this->actingAs($this->userDari($d['id_wali_user']))
            ->get(route('perangkat.kelola.kelas', $d['id_kelas']))
            ->assertOk()
            ->getContent();

        $idKetua = $d['id_jabatan_kelas'][0];
        $idSiswaKetua = $d['id_siswa'][0];

        preg_match('/<select[^>]*name="pengurus\['.$idKetua.'\]"[^>]*>(.*?)<\/select>/s', $html, $cocok);
        $this->assertNotEmpty($cocok, 'Select untuk jabatan ketua tidak ditemukan.');

        $this->assertMatchesRegularExpression(
            '/value="'.$idSiswaKetua.'"[^>]*selected/s',
            $cocok[1],
            'Pemegang jabatan saat ini harus tetap terpilih di jabatannya sendiri.'
        );
    }
}
