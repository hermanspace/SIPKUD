<?php

namespace App\Models;

use App\Models\Concerns\HasDesaScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model UnitUsaha
 *
 * Representasi unit usaha dalam BUM Desa
 * Contoh: USP (Unit Simpan Pinjam), UED-SP, Unit Perdagangan, dll
 * Setiap unit usaha memiliki laporan keuangan terpisah
 */
class UnitUsaha extends Model
{
    use HasDesaScope, HasFactory, SoftDeletes;

    protected $table = 'unit_usaha';

    protected $fillable = [
        'desa_id',
        'bumdes_id',
        'kode_unit',
        'nama_unit',
        'jenis_unit',
        'deskripsi',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    /**
     * Relasi ke desa
     */
    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    /**
     * Relasi ke jurnal
     */
    public function jurnal(): HasMany
    {
        return $this->hasMany(Jurnal::class);
    }

    /**
     * Relasi ke user pembuat
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke user yang update
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope untuk filter aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public const JENIS_SIMPAN_PINJAM = 'simpan_pinjam';

    /**
     * Jenis unit: label, warna, dan apakah modulnya sudah tersedia.
     * Unit yang modulnya belum tersedia tampil di layar pilih unit
     * sebagai "Segera hadir" dan belum bisa dimasuki.
     */
    public const JENIS = [
        'simpan_pinjam' => ['label' => 'Simpan Pinjam', 'warna' => '#0f6b45', 'tersedia' => true],
        'perdagangan' => ['label' => 'Perdagangan', 'warna' => '#8c1d2f', 'tersedia' => false],
        'produksi' => ['label' => 'Produksi', 'warna' => '#b9770e', 'tersedia' => false],
        'jasa' => ['label' => 'Jasa', 'warna' => '#1f4f8f', 'tersedia' => false],
    ];

    public function bumdes(): BelongsTo
    {
        return $this->belongsTo(Bumdes::class);
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis_unit]['label'] ?? 'Belum ditentukan';
    }

    public function warna(): string
    {
        return self::JENIS[$this->jenis_unit]['warna'] ?? '#5b6170';
    }

    /** Modul jenis unit ini sudah tersedia (bisa dimasuki). */
    public function bisaDimasuki(): bool
    {
        return $this->status === 'aktif' && (self::JENIS[$this->jenis_unit]['tersedia'] ?? false);
    }

    public function isSimpanPinjam(): bool
    {
        return $this->jenis_unit === self::JENIS_SIMPAN_PINJAM;
    }

    /**
     * Unit simpan pinjam milik desa. Bila belum ditandai, unit dengan
     * kode/nama khas USP ditandai; bila tidak ada, unit baru dibuat.
     */
    public static function simpanPinjamUntuk(int $desaId): self
    {
        $q = fn () => static::withoutGlobalScopes()->whereNull('deleted_at')->where('desa_id', $desaId);

        $unit = $q()->where('jenis_unit', self::JENIS_SIMPAN_PINJAM)->orderBy('id')->first();
        if ($unit) {
            return $unit;
        }

        $bumdes = Bumdes::untukDesa($desaId);
        $unit = $q()->whereNull('jenis_unit')
            ->where(fn ($w) => $w->whereIn(\Illuminate\Support\Facades\DB::raw('UPPER(kode_unit)'), ['USP', 'UED-SP', 'UEDSP', 'SP', 'UEK', 'UEK-SP'])
                ->orWhereRaw('LOWER(nama_unit) LIKE ?', ['%simpan%pinjam%']))
            ->orderBy('id')
            ->first();

        if (! $unit) {
            $kode = $q()->where('kode_unit', 'USP')->exists() ? 'USP-'.now()->format('His') : 'USP';
            $unit = static::withoutGlobalScopes()->create([
                'desa_id' => $desaId,
                'kode_unit' => $kode,
                'nama_unit' => 'Unit Simpan Pinjam',
                'status' => 'aktif',
            ]);
        }

        $unit->forceFill(['jenis_unit' => self::JENIS_SIMPAN_PINJAM, 'bumdes_id' => $unit->bumdes_id ?? $bumdes->id])->save();

        return $unit;
    }
}
