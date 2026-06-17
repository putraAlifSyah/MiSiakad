<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->unsignedTinyInteger('sks');
            $table->unsignedTinyInteger('semester')->nullable();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->string('jenis')->default('wajib'); // wajib|pilihan
            $table->timestamps();
        });

        Schema::create('kurikulum', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun_berlaku');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kurikulum_mk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kurikulum_id')->constrained('kurikulum')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->timestamps();
            $table->unique(['kurikulum_id', 'mata_kuliah_id']);
        });

        Schema::create('prasyarat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->foreignId('prasyarat_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['mata_kuliah_id', 'prasyarat_id']);
        });

        Schema::create('ruang', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedSmallInteger('kapasitas')->default(0);
            $table->string('gedung')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ruang');
        Schema::dropIfExists('prasyarat');
        Schema::dropIfExists('kurikulum_mk');
        Schema::dropIfExists('kurikulum');
        Schema::dropIfExists('mata_kuliah');
    }
};
