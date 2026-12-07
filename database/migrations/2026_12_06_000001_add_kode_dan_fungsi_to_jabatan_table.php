<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->string('kode', 50)->nullable()->after('nama_jabatan');
            $table->string('fungsi', 500)->nullable()->after('kode');
        });

        $definisi = [
            'kelas|Ketua Kelas' => [
                'ketua_kelas',
                'Mengoordinasikan kegiatan kelas, memimpin rapat, dan menjadi penghubung utama dengan wali kelas.',
            ],
            'kelas|Wakil Ketua Kelas' => [
                'wakil_ketua_kelas',
                'Membantu ketua kelas dan menggantikan tugas ketua saat berhalangan.',
            ],
            'kelas|Wakil Ketua' => [
                'wakil_ketua_kelas',
                'Membantu ketua kelas dan menggantikan tugas ketua saat berhalangan.',
            ],
            'kelas|Sekretaris' => [
                'sekretaris_kelas',
                'Mengelola administrasi kelas, daftar anggota, agenda, dan notulen rapat.',
            ],
            'kelas|Bendahara' => [
                'bendahara_kelas',
                'Mengelola iuran dan kas kelas serta mencatat pemasukan dan pengeluaran.',
            ],
            'kelas|Seksi Kebersihan' => [
                'seksi_kebersihan',
                'Mengoordinasikan kebersihan dan kerapian kelas.',
            ],
            'kelas|Seksi Keamanan' => [
                'seksi_keamanan',
                'Mengoordinasikan keamanan dan ketertiban kelas.',
            ],
            'organisasi|Ketua' => [
                'ketua_organisasi',
                'Memimpin organisasi, mengoordinasikan pengurus, dan menetapkan program kerja.',
            ],
            'organisasi|Wakil Ketua' => [
                'wakil_ketua_organisasi',
                'Membantu ketua organisasi dan menggantikan tugas ketua saat berhalangan.',
            ],
            'organisasi|Sekretaris' => [
                'sekretaris_organisasi',
                'Mengelola administrasi, notulen, dan arsip organisasi.',
            ],
            'organisasi|Bendahara' => [
                'bendahara_organisasi',
                'Mengelola keuangan organisasi dan menyusun laporan penggunaan dana.',
            ],
            'organisasi|Koordinator Bidang' => [
                'koordinator_bidang',
                'Mengoordinasikan pelaksanaan kegiatan pada bidang yang ditetapkan.',
            ],
        ];

        $kodeTerpakai = [];

        foreach (DB::table('jabatan')->orderBy('id_jabatan')->get() as $jabatan) {
            $kunci = $jabatan->lingkup.'|'.$jabatan->nama_jabatan;

            if (! isset($definisi[$kunci])) {
                continue;
            }

            [$kode, $fungsi] = $definisi[$kunci];
            $kunciKode = $jabatan->lingkup.'|'.$kode;

            if (isset($kodeTerpakai[$kunciKode])) {
                continue;
            }

            $kodeTerpakai[$kunciKode] = true;

            DB::table('jabatan')->where('id_jabatan', $jabatan->id_jabatan)->update([
                'kode' => $kode,
                'fungsi' => $fungsi,
            ]);
        }

        Schema::table('jabatan', function (Blueprint $table) {
            $table->unique(['lingkup', 'kode'], 'jabatan_lingkup_kode_unique');
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropUnique('jabatan_lingkup_kode_unique');
            $table->dropColumn(['kode', 'fungsi']);
        });
    }
};
