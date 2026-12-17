<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tahfidz_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santris')->onDelete('cascade');
            $table->foreignId('guru_id')->nullable()->constrained('gurus')->onDelete('set null');
            $table->date('tanggal');
            $table->string('jenis_setoran'); // Ziyadah, Muraja'ah, Ujian Juz
            $table->integer('juz_mulai')->nullable();
            $table->integer('juz_selesai')->nullable();
            $table->string('surat_mulai')->nullable();
            $table->integer('ayat_mulai')->nullable();
            $table->string('surat_selesai')->nullable();
            $table->integer('ayat_selesai')->nullable();
            $table->decimal('jumlah_halaman', 4, 1)->default(1.0);
            $table->string('predikat_mutu'); // Mumtaz (A), Jayyid Jiddan (B), Jayyid (C), Maqbul (D)
            $table->text('keterangan')->nullable();
            $table->string('status_wa')->default('pending'); // pending, sent, failed
            $table->timestamps();

            $table->index(['santri_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tahfidz_progress');
    }
};
