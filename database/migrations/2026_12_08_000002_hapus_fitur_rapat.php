<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus total fitur rapat dari basis data.
 *
 * Fitur rapat tidak termasuk lingkup yang disetujui klien dan tidak pernah
 * didokumentasikan pada laporan (kata "rapat" tidak muncul satu kali pun pada
 * dokumen laporan).
 *
 * Berkas migrasi pembuat tabel rapat sudah dihapus seluruhnya, sehingga pada
 * basis data baru tabelnya tidak pernah dibuat dan migrasi ini hanya bertindak
 * sebagai penjaga. Pada basis data yang sudah terlanjur menjalankannya
 * (production), migrasi ini yang menghapus tabel beserta hak aksesnya.
 *
 * Urutan drop penting: `rapat_presensi` memiliki foreign key ke `rapat`,
 * sehingga tabel anak harus dihapus lebih dahulu.
 */
return new class extends Migration
{
    /** Anak lebih dahulu, induk terakhir. */
    private const TABEL = ['rapat_presensi', 'rapat'];

    /** Akun basis data yang pernah diberi hak atas tabel rapat. */
    private const AKUN = ['DB_USERNAME_SISWA' => 'siswa_app', 'DB_USERNAME_GURU' => 'guru_app'];

    private function mysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    /**
     * MySQL tidak mencabut hak tabel secara otomatis saat tabelnya di-drop,
     * jadi hak lama dibersihkan lebih dahulu agar tidak menyisakan entri yatim
     * pada mysql.tables_priv.
     */
    private function cabutHak(): void
    {
        if (! $this->mysql()) {
            return;
        }

        $db = config('database.connections.mysql.database');
        $host = env('DB_USER_HOST', 'localhost');

        foreach (self::AKUN as $kunci => $bawaan) {
            $akun = env($kunci, $bawaan);

            foreach (self::TABEL as $tabel) {
                try {
                    DB::unprepared("REVOKE ALL PRIVILEGES ON `{$db}`.`{$tabel}` FROM '{$akun}'@'{$host}'");
                } catch (QueryException $e) {
                    // 1147: grant memang tidak pernah ada (kondisi normal pada
                    // basis data baru). 1044/1142/1146: hak atau tabelnya tidak ada.
                    $kode = (int) ($e->errorInfo[1] ?? 0);
                    if (! in_array($kode, [1044, 1142, 1146, 1147, 1227], true)) {
                        throw $e;
                    }

                    Log::info("Migrasi hapus rapat: lewati REVOKE {$tabel} untuk {$akun} (kode {$kode}).");
                }
            }
        }

        DB::unprepared('FLUSH PRIVILEGES');
    }

    public function up(): void
    {
        $this->cabutHak();

        foreach (self::TABEL as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }

    /**
     * Mengembalikan struktur kedua tabel memakai SQL literal, bukan kelas enum,
     * karena berkas enum ikut dihapus bersama fiturnya.
     */
    public function down(): void
    {
        if (! Schema::hasTable('rapat')) {
            Schema::create('rapat', function ($table) {
                $table->increments('id_rapat');
                $table->unsignedInteger('id_kelas');
                $table->string('judul', 150);
                $table->date('tanggal');
                $table->enum('jenis', ['kelas', 'pengurus']);
                $table->enum('status', ['draft', 'terbuka', 'ditutup', 'disahkan'])->default('draft');
                $table->text('notulen')->nullable();
                $table->unsignedInteger('dibuat_oleh');
                $table->unsignedInteger('disahkan_oleh')->nullable();
                $table->dateTime('disahkan_pada')->nullable();
                $table->timestamps();

                $table->index(['id_kelas', 'tanggal']);

                $table->foreign('id_kelas')->references('id_kelas')->on('kelas')->cascadeOnDelete();
                $table->foreign('dibuat_oleh')->references('id_user')->on('users')->restrictOnDelete();
                $table->foreign('disahkan_oleh')->references('id_user')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('rapat_presensi')) {
            Schema::create('rapat_presensi', function ($table) {
                $table->increments('id_presensi');
                $table->unsignedInteger('id_rapat');
                $table->unsignedInteger('id_siswa');
                $table->enum('status', ['hadir', 'izin', 'sakit', 'alpa']);
                $table->text('keterangan')->nullable();
                $table->unsignedInteger('dicatat_oleh');
                $table->timestamps();

                $table->unique(['id_rapat', 'id_siswa']);
                $table->index('id_siswa');

                $table->foreign('id_rapat')->references('id_rapat')->on('rapat')->cascadeOnDelete();
                $table->foreign('id_siswa')->references('id_siswa')->on('siswa')->cascadeOnDelete();
                $table->foreign('dicatat_oleh')->references('id_user')->on('users')->restrictOnDelete();
            });
        }
    }
};
