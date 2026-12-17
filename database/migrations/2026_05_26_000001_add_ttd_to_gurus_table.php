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
        if (!Schema::hasTable('gurus') || Schema::hasColumn('gurus', 'ttd')) {
            return;
        }

        Schema::table('gurus', function (Blueprint $table) {
            $table->longText('ttd')->nullable()->comment('Tanda Tangan Digital (Base64)');
        });
    }

    /**
     * Rollback the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('gurus') || !Schema::hasColumn('gurus', 'ttd')) {
            return;
        }

        Schema::table('gurus', function (Blueprint $table) {
            $table->dropColumn('ttd');
        });
    }
};
