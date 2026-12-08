<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus kolom `jabatan.urutan`.
 *
 * Kolom ini hanya dipakai untuk mengurutkan tampilan. Urutan tampil kini
 * memakai nama jabatan, sehingga kolomnya tidak lagi diperlukan dan tidak
 * perlu diisi manual saat menambah jabatan.
 *
 * Empat view menyebut `j.urutan`, dan MySQL menolak DROP COLUMN selama masih
 * ada view yang bergantung padanya (error 1350). Karena itu view diganti lebih
 * dahulu tanpa kolom tersebut. `CREATE OR REPLACE VIEW` tidak menghapus objek
 * view sehingga GRANT SELECT yang sudah ada tetap berlaku.
 */
return new class extends Migration
{
    /** View yang menyebut `jabatan.urutan`, beserta akun yang memegang haknya. */
    private const VIEW_BERURUTAN = [
        'v_pengurus_lengkap' => ['admin', 'guru', 'siswa'],
        'v_pengurus_organisasi_lengkap' => ['admin', 'guru', 'siswa'],
        'v_perangkat_kelas_siswa' => ['siswa'],
        'v_perangkat_organisasi_siswa' => ['siswa'],
    ];

    private function mysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function userHost(): string
    {
        return env('DB_USER_HOST', 'localhost');
    }

    private function akun(string $peran): string
    {
        return match ($peran) {
            'admin' => env('DB_USERNAME_ADMIN', 'admin_app'),
            'guru' => env('DB_USERNAME_GURU', 'guru_app'),
            'siswa' => env('DB_USERNAME_SISWA', 'siswa_app'),
            default => env('DB_USERNAME_ORTU', 'ortu_app'),
        };
    }

    public function up(): void
    {
        if (! $this->mysql()) {
            return;
        }

        $this->buatView(false);

        if (Schema::hasColumn('jabatan', 'urutan')) {
            Schema::table('jabatan', function ($table) {
                $table->dropColumn('urutan');
            });
        }
    }

    public function down(): void
    {
        if (! $this->mysql()) {
            return;
        }

        if (! Schema::hasColumn('jabatan', 'urutan')) {
            Schema::table('jabatan', function ($table) {
                $table->unsignedTinyInteger('urutan')->default(0)->after('kuota');
            });
        }

        $this->buatView(true);
    }

    /**
     * @param  bool  $denganUrutan  true untuk mengembalikan bentuk lama (down()).
     */
    private function buatView(bool $denganUrutan): void
    {
        $kolomUrutan = $denganUrutan ? "\n    j.urutan," : '';

        DB::unprepared(<<<SQL
CREATE OR REPLACE VIEW v_pengurus_lengkap AS
SELECT
    pk.id_pengurus_kelas,
    pk.id_kelas,
    k.nama_kelas,
    k.tingkat,
    k.jurusan,
    pk.id_siswa,
    s.nis,
    s.nama_siswa,
    s.jenis_kelamin,
    s.foto_url,
    pk.id_jabatan,
    j.nama_jabatan,{$kolomUrutan}
    j.lingkup
FROM pengurus_kelas pk
INNER JOIN kelas k ON k.id_kelas = pk.id_kelas
INNER JOIN siswa s ON s.id_siswa = pk.id_siswa
INNER JOIN jabatan j ON j.id_jabatan = pk.id_jabatan
SQL);

        DB::unprepared(<<<SQL
CREATE OR REPLACE VIEW v_pengurus_organisasi_lengkap AS
SELECT
    po.id_pengurus_org,
    po.id_organisasi,
    o.nama_organisasi,
    o.singkatan,
    po.id_tahun_ajaran,
    t.nama AS nama_tahun_ajaran,
    po.id_siswa,
    s.nis,
    s.nama_siswa,
    s.jenis_kelamin,
    s.foto_url,
    po.id_jabatan,
    j.nama_jabatan,{$kolomUrutan}
    po.bidang
FROM pengurus_organisasi po
INNER JOIN organisasi o ON o.id_organisasi = po.id_organisasi
INNER JOIN tahun_ajaran t ON t.id_tahun_ajaran = po.id_tahun_ajaran
INNER JOIN siswa s ON s.id_siswa = po.id_siswa
INNER JOIN jabatan j ON j.id_jabatan = po.id_jabatan
SQL);

        DB::unprepared(<<<SQL
CREATE OR REPLACE VIEW v_perangkat_kelas_siswa AS
SELECT
    pk.id_siswa,
    k.nama_kelas,
    j.nama_jabatan,{$kolomUrutan}
    s.nama_siswa,
    s.nis
FROM pengurus_kelas pk
INNER JOIN kelas k ON k.id_kelas = pk.id_kelas
INNER JOIN jabatan j ON j.id_jabatan = pk.id_jabatan
INNER JOIN siswa s ON s.id_siswa = pk.id_siswa
SQL);

        DB::unprepared(<<<SQL
CREATE OR REPLACE VIEW v_perangkat_organisasi_siswa AS
SELECT
    po.id_siswa,
    o.nama_organisasi,
    j.nama_jabatan,{$kolomUrutan}
    po.bidang,
    ta.nama AS nama_tahun_ajaran,
    s.nama_siswa,
    s.nis
FROM pengurus_organisasi po
INNER JOIN organisasi o ON o.id_organisasi = po.id_organisasi
INNER JOIN jabatan j ON j.id_jabatan = po.id_jabatan
INNER JOIN tahun_ajaran ta ON ta.id_tahun_ajaran = po.id_tahun_ajaran
INNER JOIN siswa s ON s.id_siswa = po.id_siswa
SQL);

        $this->pastikanHak();
    }

    /**
     * CREATE OR REPLACE VIEW mempertahankan GRANT yang sudah ada. Penegasan ini
     * hanya jaring pengaman untuk basis data yang hak view-nya belum pernah
     * diberikan (mis. DB_SKIP_ROLE_USERS), jadi kegagalannya tidak fatal.
     */
    private function pastikanHak(): void
    {
        if (filter_var(env('DB_SKIP_ROLE_USERS', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $db = config('database.connections.mysql.database');
        $host = $this->userHost();

        foreach (self::VIEW_BERURUTAN as $view => $peran) {
            foreach ($peran as $p) {
                $akun = $this->akun($p);

                try {
                    DB::unprepared("GRANT SELECT ON `{$db}`.`{$view}` TO '{$akun}'@'{$host}'");
                } catch (QueryException $e) {
                    $kode = (int) ($e->errorInfo[1] ?? 0);
                    if (! in_array($kode, [1044, 1142, 1146, 1147, 1227], true)) {
                        throw $e;
                    }

                    Log::info("Migrasi hapus kolom urutan: lewati GRANT {$view} untuk {$akun} (kode {$kode}).");
                }
            }
        }
    }
};
