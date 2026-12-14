<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda kapan bukti pencairan / kwitansi pertama kali dicetak,
 * agar cetakan berikutnya ditandai "SALINAN".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman', function (Blueprint $table) {
            $table->timestamp('bukti_dicetak_at')->nullable();
        });
        Schema::table('angsuran_pinjaman', function (Blueprint $table) {
            $table->timestamp('kwitansi_dicetak_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pinjaman', fn (Blueprint $t) => $t->dropColumn('bukti_dicetak_at'));
        Schema::table('angsuran_pinjaman', fn (Blueprint $t) => $t->dropColumn('kwitansi_dicetak_at'));
    }
};
