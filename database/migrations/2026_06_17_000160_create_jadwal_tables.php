<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('ruang_id')->nullable()->constrained('ruang')->nullOnDelete();
            $table->string('kelas')->default('A');
            $table->unsignedTinyInteger('hari'); // 1=Senin .. 7=Minggu
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('semester'); // ganjil|genap
            $table->unsignedSmallInteger('tahun');
            $table->unsignedSmallInteger('kuota')->default(40);
            $table->timestamps();
        });

        Schema::create('jadwal_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->foreignId('ruang_id')->nullable()->constrained('ruang')->nullOnDelete();
            $table->string('tipe'); // uts|uas
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('semester');
            $table->unsignedSmallInteger('tahun');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_ujian');
        Schema::dropIfExists('jadwal');
    }
};
