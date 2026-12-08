<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alokasi (pembagian) SHU per desa per tahun buku.
 *
 * Persentase ditetapkan masing-masing desa sesuai kesepakatan
 * musyawarah, dan disimpan per tahun supaya perubahan persentase
 * tidak mengubah laporan SHU tahun-tahun sebelumnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alokasi_shu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desa')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('nama', 100);
            $table->decimal('persen', 5, 2);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['desa_id', 'tahun', 'nama']);
            $table->index(['desa_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alokasi_shu');
    }
};
