<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('semester');
            $table->unsignedSmallInteger('tahun');
            $table->string('jenis'); // spp|ukt|wisuda|denda|lainnya
            $table->decimal('jumlah', 14, 2);
            $table->decimal('denda', 14, 2)->default(0);
            $table->string('status')->default('belum_bayar'); // belum_bayar|sebagian|lunas
            $table->date('due_date')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $table->decimal('jumlah', 14, 2);
            $table->string('metode')->nullable(); // va|transfer|ewallet
            $table->string('transaction_id')->nullable()->unique();
            $table->string('status')->default('pending'); // pending|sukses|gagal
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('beasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('nama');
            $table->decimal('jumlah', 14, 2);
            $table->string('semester')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beasiswa');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('tagihan');
    }
};
