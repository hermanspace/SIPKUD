<?php

namespace App\Models;

use App\Models\Concerns\HasDesaScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu komponen pembagian SHU (mis. Jasa Anggota 40%) milik sebuah desa
 * untuk satu tahun buku. Lihat AlokasiShuService.
 */
class AlokasiShu extends Model
{
    use HasDesaScope;

    protected $table = 'alokasi_shu';

    protected $fillable = [
        'desa_id',
        'tahun',
        'nama',
        'persen',
        'urutan',
        'updated_by',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'persen' => 'decimal:2',
        'urutan' => 'integer',
    ];

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }
}
