<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lihat catatan di 2026_12_07_000001: enum ditulis langsung karena class
// App\Enums\StatusPresensiRapat sudah dihapus bersama fitur rapat.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapat_presensi', function (Blueprint $table) {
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

    public function down(): void
    {
        Schema::dropIfExists('rapat_presensi');
    }
};
