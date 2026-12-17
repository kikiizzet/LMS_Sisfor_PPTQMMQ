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
        Schema::create('wa_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santris')->onDelete('cascade');
            $table->string('no_wa_tujuan', 25);
            $table->string('jenis_pesan'); // Progres Mingguan, Progres Semester, Pengumuman Prestasi
            $table->text('pesan');
            $table->string('status'); // success, failed
            $table->text('catatan_error')->nullable();
            $table->timestamp('dikirim_pada')->useCurrent();
            $table->timestamps();

            $table->index(['santri_id', 'dikirim_pada']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wa_notification_logs');
    }
};
