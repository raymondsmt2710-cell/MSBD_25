<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Memastikan hak akses tabel rapat tersedia untuk setiap akun basis data yang
 * dipakai peran terkait.
 *
 * Uji ini penting karena aplikasi mengganti koneksi basis data sesuai peran
 * (lihat App\Http\Middleware\DBDynamicConnection). Bila satu akun saja tidak
 * memiliki GRANT pada tabel rapat, halaman rapat akan gagal dengan HTTP 500
 * hanya untuk peran tersebut — persis gejala yang pernah terjadi pada guru.
 */
class RapatGrantTest extends TestCase
{
    private function lewatiJikaBukanMysql(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Bukan MySQL.');
        }
    }

    /**
     * Mengambil seluruh baris SHOW GRANTS untuk satu akun.
     */
    private function grants(string $akun): string
    {
        $host = env('DB_USER_HOST', 'localhost');

        try {
            $hasil = DB::select("SHOW GRANTS FOR '{$akun}'@'{$host}'");
        } catch (\Throwable $e) {
            $this->markTestSkipped("Akun {$akun} tidak tersedia: ".$e->getMessage());
        }

        return collect($hasil)
            ->map(fn ($baris) => implode(' ', array_values((array) $baris)))
            ->implode("\n");
    }

    public function test_siswa_app_punya_akses_rapat(): void
    {
        $this->lewatiJikaBukanMysql();

        $gabungan = $this->grants('siswa_app');

        $this->assertStringContainsString('`rapat`', $gabungan);
        $this->assertStringContainsString('`rapat_presensi`', $gabungan);
    }

    public function test_guru_app_punya_akses_rapat(): void
    {
        $this->lewatiJikaBukanMysql();

        $gabungan = $this->grants('guru_app');

        $this->assertStringContainsString('`rapat`', $gabungan);
        $this->assertStringContainsString('`rapat_presensi`', $gabungan);
    }

    /**
     * Hak guru tidak boleh hanya baca: guru (wali kelas) membuka rapat,
     * mengisi notulen, dan mencatat presensi.
     */
    public function test_guru_app_dapat_menulis_rapat(): void
    {
        $this->lewatiJikaBukanMysql();

        $gabungan = $this->grants('guru_app');

        $this->assertMatchesRegularExpression(
            '/GRANT .*INSERT.*ON `[^`]+`\.`rapat`/i',
            $gabungan,
            'guru_app memerlukan INSERT pada tabel rapat untuk membuat rapat.'
        );

        $this->assertMatchesRegularExpression(
            '/GRANT .*UPDATE.*ON `[^`]+`\.`rapat`/i',
            $gabungan,
            'guru_app memerlukan UPDATE pada tabel rapat untuk membuka/menutup rapat dan menyimpan notulen.'
        );

        $this->assertMatchesRegularExpression(
            '/GRANT .*DELETE.*ON `[^`]+`\.`rapat_presensi`/i',
            $gabungan,
            'guru_app memerlukan DELETE pada rapat_presensi saat status presensi dikosongkan.'
        );
    }
}
