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
        Schema::table('diskon_promos', function (Blueprint $table) {
            $table->unsignedBigInteger('id_produk')->nullable()->change();
            $table->date('tgl_mulai')->nullable()->change();
            $table->date('tgl_akhir')->nullable()->change();
            if (!Schema::hasColumn('diskon_promos', 'berlaku_selamanya')) {
                $table->boolean('berlaku_selamanya')->default(false)->after('persentase');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('diskon_promos', function (Blueprint $table) {
            if (Schema::hasColumn('diskon_promos', 'berlaku_selamanya')) {
                $table->dropColumn('berlaku_selamanya');
            }
        });
    }
};

