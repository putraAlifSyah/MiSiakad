<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nidn')->unique();
            $table->string('nama');
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('jabatan')->nullable();   // jabatan fungsional
            $table->string('golongan')->nullable();
            $table->timestamps();
        });

        Schema::create('staf', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nip')->unique();
            $table->string('nama');
            $table->string('unit')->nullable();
            $table->string('jabatan')->nullable();
            $table->timestamps();
        });

        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nim')->unique();
            $table->string('nama');
            $table->unsignedSmallInteger('angkatan');
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('dosen_wali_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('status')->default('aktif'); // aktif|cuti|nonaktif|do|lulus
            $table->string('foto_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa');
        Schema::dropIfExists('staf');
        Schema::dropIfExists('dosen');
    }
};
