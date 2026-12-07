<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    private const MILIK_FITUR = ['rapat', 'rapat_presensi'];

    private function mysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function akunSiswa(): string
    {
        return env('DB_USERNAME_SISWA', 'siswa_app');
    }

    private function jalankan(string $sql): void
    {
        try {
            DB::unprepared($sql);
        } catch (QueryException $e) {
            $kode = (int) ($e->errorInfo[1] ?? 0);
            if (! in_array($kode, [1044, 1133, 1142, 1146, 1227], true)) {
                throw $e;
            }
            Log::error("Migrasi 2026_12_07_000003 melewati: {$sql}. Kode {$kode}: ".$e->getMessage());
        }
    }

    public function up(): void
    {
        if (! $this->mysql()) {
            return;
        }

        if (filter_var(env('DB_SKIP_ROLE_USERS', false), FILTER_VALIDATE_BOOLEAN)) {
            Log::warning('Migrasi 2026_12_07_000003 dilewati karena DB_SKIP_ROLE_USERS=true.');

            return;
        }

        $db = config('database.connections.mysql.database');
        $host = env('DB_USER_HOST', 'localhost');
        $siswa = $this->akunSiswa();

        foreach (self::MILIK_FITUR as $tabel) {
            $this->jalankan("GRANT SELECT, INSERT, UPDATE ON `{$db}`.`{$tabel}` TO '{$siswa}'@'{$host}'");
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
        $siswa = $this->akunSiswa();

        foreach (self::MILIK_FITUR as $tabel) {
            $this->jalankan("REVOKE ALL PRIVILEGES ON `{$db}`.`{$tabel}` FROM '{$siswa}'@'{$host}'");
        }

        DB::unprepared('FLUSH PRIVILEGES');
    }
};
