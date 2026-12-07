<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Melengkapi hak akses tabel rapat untuk akun guru.
 *
 * Latar belakang: migrasi 2026_12_07_000003_grant_rapat hanya memberi GRANT
 * kepada akun siswa. Akibatnya, ketika middleware DBDynamicConnection memakai
 * koneksi mysql_guru, query ke tabel rapat ditolak MySQL dengan
 * "Access denied" dan halaman /siswa/rapat mengembalikan HTTP 500 untuk peran
 * guru — padahal rutenya memang mengizinkan guru (wali kelas) mengelola rapat.
 * Peran siswa tidak terpengaruh karena sudah memiliki hak tersebut, sehingga
 * gejala hanya muncul pada guru.
 *
 * Hak yang diberikan mengikuti kebutuhan RapatController:
 * - rapat          : SELECT (daftar/detail), INSERT (store), UPDATE (buka, notulen, tutup, sahkan)
 * - rapat_presensi : SELECT, INSERT, UPDATE (presensi), DELETE (baris yang statusnya dikosongkan)
 *
 * Akun admin memakai ALL PRIVILEGES dan bendahara_kas memakai akun siswa,
 * jadi keduanya tidak perlu ditambahkan di sini.
 */
return new class extends Migration
{
    /**
     * Tabel rapat beserta hak yang dibutuhkan peran guru.
     *
     * @var array<string, string>
     */
    private const HAK_GURU = [
        'rapat' => 'SELECT, INSERT, UPDATE',
        'rapat_presensi' => 'SELECT, INSERT, UPDATE, DELETE',
    ];

    /**
     * Kode galat MySQL yang boleh diabaikan agar migrasi tidak menggagalkan
     * deploy ketika akun basis data belum ada atau proses migrasi berjalan
     * tanpa hak GRANT (mis. saat pengujian atau di lingkungan non-MySQL).
     *
     * @var list<int>
     */
    private const KODE_AMAN = [1044, 1133, 1142, 1146, 1227];

    private function mysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function akunGuru(): string
    {
        return env('DB_USERNAME_GURU', 'guru_app');
    }

    private function jalankan(string $sql): void
    {
        try {
            DB::unprepared($sql);
        } catch (QueryException $e) {
            $kode = (int) ($e->errorInfo[1] ?? 0);
            if (! in_array($kode, self::KODE_AMAN, true)) {
                throw $e;
            }
            Log::error("Migrasi 2026_12_08_000001 melewati: {$sql}. Kode {$kode}: ".$e->getMessage());
        }
    }

    public function up(): void
    {
        if (! $this->mysql()) {
            return;
        }

        if (filter_var(env('DB_SKIP_ROLE_USERS', false), FILTER_VALIDATE_BOOLEAN)) {
            Log::warning('Migrasi 2026_12_08_000001 dilewati karena DB_SKIP_ROLE_USERS=true.');

            return;
        }

        $db = config('database.connections.mysql.database');
        $host = env('DB_USER_HOST', 'localhost');
        $guru = $this->akunGuru();

        foreach (self::HAK_GURU as $tabel => $hak) {
            $this->jalankan("GRANT {$hak} ON `{$db}`.`{$tabel}` TO '{$guru}'@'{$host}'");
        }

        DB::unprepared('FLUSH PRIVILEGES');
    }

    public function down(): void
    {
        if (! $this->mysql()) {
            return;
        }

        $db = config('database.connections.mysql.database');
        $host = env('DB_USER_HOST', 'localhost');
        $guru = $this->akunGuru();

        foreach (array_keys(self::HAK_GURU) as $tabel) {
            $this->jalankan("REVOKE ALL PRIVILEGES ON `{$db}`.`{$tabel}` FROM '{$guru}'@'{$host}'");
        }

        DB::unprepared('FLUSH PRIVILEGES');
    }
};
