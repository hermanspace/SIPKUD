<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * BUMDes: badan usaha induk satu desa (selalu satu per desa).
 * Unit usaha (simpan pinjam, perdagangan, dst.) berada di bawahnya.
 */
class Bumdes extends Model
{
    protected $table = 'bumdes';

    protected $fillable = [
        'desa_id',
        'nama',
        'nomor_badan_hukum',
        'tanggal_berdiri',
        'alamat',
        'nama_direktur',
        'nama_bendahara',
        'telepon',
    ];

    protected function casts(): array
    {
        return ['tanggal_berdiri' => 'date'];
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function unitUsaha(): HasMany
    {
        return $this->hasMany(UnitUsaha::class);
    }

    /** BUMDes milik desa; dibuat otomatis bila belum ada. */
    public static function untukDesa(int $desaId): self
    {
        return static::firstOrCreate(
            ['desa_id' => $desaId],
            ['nama' => 'BUMDes '.(Desa::find($desaId)?->nama_desa ?? '')],
        );
    }
}
