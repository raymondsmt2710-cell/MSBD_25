<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur rapat kelas dihapus dari aplikasi, jadi tabelnya ikut dibuang.
 *
 * Tabel dihapus lebih dulu, baru GRANT-nya dicabut. MySQL menolak REVOKE pada
 * objek yang sudah tidak ada, sedangkan DROP TABLE otomatis membersihkan
 * GRANT tingkat tabel untuk tabel tersebut.
 */
return new class extends Migration
{
    private const TABEL = ['rapat_presensi', 'rapat'];

    private function mysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (self::TABEL as $tabel) {
            Schema::dropIfExists($tabel);
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Sengaja tidak dipulihkan: skema rapat sudah tidak dipakai aplikasi.
        // Untuk mengembalikannya, jalankan ulang migrasi 2026_12_07_000001
        // dan 2026_12_07_000002.
        Log::info('Migrasi hapus_rapat: down() tidak memulihkan tabel rapat.');
    }
};
