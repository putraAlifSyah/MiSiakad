<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pertemuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal')->cascadeOnDelete();
            $table->unsignedTinyInteger('pertemuan_ke')->nullable();
            $table->date('tanggal');
            $table->string('materi')->nullable();
            $table->string('qr_token')->nullable()->unique();
            $table->timestamp('qr_expired_at')->nullable();
            $table->timestamps();
        });

        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pertemuan_id')->constrained('pertemuan')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('status')->default('hadir'); // hadir|izin|sakit|alpha
            $table->timestamp('waktu')->nullable();
            $table->timestamps();
            $table->unique(['pertemuan_id', 'mahasiswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
        Schema::dropIfExists('pertemuan');
    }
};
