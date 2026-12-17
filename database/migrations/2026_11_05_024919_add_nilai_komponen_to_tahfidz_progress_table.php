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
        Schema::table('tahfidz_progress', function (Blueprint $table) {
            $table->integer('nilai_adab')->default(0)->after('jumlah_halaman');
            $table->integer('nilai_kelancaran')->default(0)->after('nilai_adab');
            $table->integer('nilai_tajwid')->default(0)->after('nilai_kelancaran');
            $table->integer('nilai_fashahah')->default(0)->after('nilai_tajwid');
            $table->decimal('nilai_rata_rata', 5, 2)->default(0)->after('nilai_fashahah');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tahfidz_progress', function (Blueprint $table) {
            $table->dropColumn([
                'nilai_adab',
                'nilai_kelancaran',
                'nilai_tajwid',
                'nilai_fashahah',
                'nilai_rata_rata',
            ]);
        });
    }
};
