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
        Schema::table('transaksis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksis', 'uang_diterima')) {
                $table->decimal('uang_diterima', 15, 2)->nullable()->after('total_belanja');
            }
            if (!Schema::hasColumn('transaksis', 'kembalian')) {
                $table->decimal('kembalian', 15, 2)->nullable()->after('uang_diterima');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (Schema::hasColumn('transaksis', 'kembalian')) {
                $table->dropColumn('kembalian');
            }
            if (Schema::hasColumn('transaksis', 'uang_diterima')) {
                $table->dropColumn('uang_diterima');
            }
        });
    }
};

