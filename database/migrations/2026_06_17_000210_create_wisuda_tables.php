<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wisuda', function (Blueprint $table) {
            $table->id();
            $table->string('periode');
            $table->date('tanggal')->nullable();
            $table->unsignedSmallInteger('kuota')->default(0);
            $table->decimal('biaya', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('kelulusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->date('tanggal_lulus')->nullable();
            $table->decimal('ipk_akhir', 4, 2)->nullable();
            $table->unsignedSmallInteger('total_sks')->nullable();
            $table->string('predikat')->nullable(); // memuaskan|sangat_memuaskan|cumlaude
            $table->string('no_ijazah')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('pendaftaran_wisuda', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('wisuda_id')->constrained('wisuda')->cascadeOnDelete();
            $table->string('status')->default('diajukan'); // diajukan|diverifikasi|ditolak
            $table->json('dokumen')->nullable();
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'wisuda_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_wisuda');
        Schema::dropIfExists('kelulusan');
        Schema::dropIfExists('wisuda');
    }
};
