<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->constrained('jadwal')->cascadeOnDelete();
            $table->string('semester');
            $table->unsignedSmallInteger('tahun');
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('nilai_huruf', 2)->nullable();
            $table->decimal('bobot', 3, 2)->nullable(); // mutu: 4.00 dst
            $table->boolean('locked')->default(false);
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'jadwal_id']);
        });

        Schema::create('nilai_komponen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nilai_id')->constrained('nilai')->cascadeOnDelete();
            $table->string('komponen'); // tugas|uts|uas|kuis
            $table->unsignedTinyInteger('bobot'); // persen
            $table->decimal('nilai_angka', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_komponen');
        Schema::dropIfExists('nilai');
    }
};
