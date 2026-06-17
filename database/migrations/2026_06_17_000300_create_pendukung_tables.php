<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('link')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul');
            $table->text('isi');
            $table->string('target')->nullable(); // null = semua, atau slug role
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('surat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('jenis'); // aktif_kuliah|rekomendasi|lainnya
            $table->text('keperluan');
            $table->string('status')->default('diajukan'); // diajukan|diproses|selesai|ditolak
            $table->string('file_path')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('edom', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->constrained('jadwal')->cascadeOnDelete();
            $table->json('jawaban'); // {aspek: skor 1-5}
            $table->text('komentar')->nullable();
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'jadwal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edom');
        Schema::dropIfExists('surat');
        Schema::dropIfExists('pengumuman');
        Schema::dropIfExists('app_notifications');
    }
};
