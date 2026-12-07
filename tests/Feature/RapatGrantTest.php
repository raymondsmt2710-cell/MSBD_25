<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RapatGrantTest extends TestCase
{
    public function test_siswa_app_punya_akses_rapat(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Bukan MySQL.');
        }

        try {
            $hasil = DB::select("SHOW GRANTS FOR 'siswa_app'@'localhost'");
        } catch (\Throwable $e) {
            $this->markTestSkipped('Akun siswa_app tidak tersedia: '.$e->getMessage());
        }

        $gabungan = collect($hasil)->map(fn ($baris) => implode(' ', array_values((array) $baris)))->implode("\n");

        $this->assertStringContainsString('`rapat`', $gabungan);
        $this->assertStringContainsString('`rapat_presensi`', $gabungan);
    }
}
