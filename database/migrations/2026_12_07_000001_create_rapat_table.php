<?php

use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapat', function (Blueprint $table) {
            $table->increments('id_rapat');
            $table->unsignedInteger('id_kelas');
            $table->string('judul', 150);
            $table->date('tanggal');
            $table->enum('jenis', JenisRapat::values());
            $table->enum('status', StatusRapat::values())->default(StatusRapat::Draft->value);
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

    public function down(): void
    {
        Schema::dropIfExists('rapat');
    }
};
