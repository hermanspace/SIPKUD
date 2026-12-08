<?php

namespace App\Services;

use App\Models\AlokasiShu;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alokasi (pembagian) SHU per desa per tahun buku.
 *
 * Urutan sumber data untuk (desa, tahun):
 *  1. alokasi yang disimpan desa untuk tahun itu;
 *  2. bila belum ada, alokasi tahun terakhir sebelumnya milik desa itu
 *     (persentase biasanya berlanjut sampai musyawarah mengubahnya);
 *  3. bila desa belum pernah mengatur, template standar di
 *     config/accounting.php (alokasi_shu).
 */
class AlokasiShuService
{
    public const SUMBER_TAHUN_INI = 'tahun_ini';

    public const SUMBER_TAHUN_SEBELUMNYA = 'tahun_sebelumnya';

    public const SUMBER_STANDAR = 'standar';

    /**
     * @return array{sumber: string, tahun_sumber: ?int, items: array<int, array{nama: string, persen: float}>}
     */
    public function untuk(int $desaId, int $tahun): array
    {
        $tahunSumber = AlokasiShu::withoutGlobalScopes()
            ->where('desa_id', $desaId)
            ->where('tahun', '<=', $tahun)
            ->max('tahun');

        if ($tahunSumber === null) {
            return [
                'sumber' => self::SUMBER_STANDAR,
                'tahun_sumber' => null,
                'items' => $this->standar(),
            ];
        }

        $items = AlokasiShu::withoutGlobalScopes()
            ->where('desa_id', $desaId)
            ->where('tahun', $tahunSumber)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (AlokasiShu $a) => ['nama' => $a->nama, 'persen' => (float) $a->persen])
            ->all();

        return [
            'sumber' => (int) $tahunSumber === $tahun ? self::SUMBER_TAHUN_INI : self::SUMBER_TAHUN_SEBELUMNYA,
            'tahun_sumber' => (int) $tahunSumber,
            'items' => $items,
        ];
    }

    /**
     * Komponen alokasi beserta jumlah rupiahnya untuk SHU tertentu.
     * SHU negatif (rugi) tidak dibagi.
     *
     * @return array<int, array{nama: string, persen: float, jumlah: float}>
     */
    public function hitung(int $desaId, int $tahun, float $shu): array
    {
        $dasar = max(0, $shu);

        return array_map(fn (array $a) => [
            'nama' => $a['nama'],
            'persen' => $a['persen'],
            'jumlah' => round($dasar * $a['persen'] / 100, 2),
        ], $this->untuk($desaId, $tahun)['items']);
    }

    /**
     * Simpan alokasi satu tahun buku (mengganti seluruh komponen tahun itu).
     *
     * @param  array<int, array{nama: mixed, persen: mixed}>  $items
     *
     * @throws ValidationException
     */
    public function simpan(int $desaId, int $tahun, array $items, ?int $userId = null): void
    {
        $bersih = [];
        $errors = [];

        foreach (array_values($items) as $i => $item) {
            $nama = trim((string) ($item['nama'] ?? ''));
            $persen = $item['persen'] ?? null;

            if ($nama === '') {
                $errors["items.$i.nama"] = 'Nama komponen wajib diisi.';
            } elseif (mb_strlen($nama) > 100) {
                $errors["items.$i.nama"] = 'Nama komponen maksimal 100 karakter.';
            }

            if (! is_numeric($persen) || (float) $persen <= 0 || (float) $persen > 100) {
                $errors["items.$i.persen"] = 'Persen harus lebih dari 0 dan maksimal 100.';
            }

            $bersih[] = ['nama' => $nama, 'persen' => round((float) $persen, 2)];
        }

        if ($bersih === []) {
            $errors['items'] = 'Minimal harus ada satu komponen alokasi.';
        }

        $namaKecil = array_map(fn ($a) => mb_strtolower($a['nama']), $bersih);
        if (count($namaKecil) !== count(array_unique($namaKecil))) {
            $errors['items'] = 'Nama komponen tidak boleh ada yang sama.';
        }

        $total = round(array_sum(array_column($bersih, 'persen')), 2);
        if ($errors === [] && abs($total - 100) > 0.001) {
            $errors['items'] = sprintf('Total persentase harus 100%% (saat ini %s%%).', rtrim(rtrim(number_format($total, 2, ',', '.'), '0'), ','));
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($desaId, $tahun, $bersih, $userId) {
            AlokasiShu::withoutGlobalScopes()
                ->where('desa_id', $desaId)
                ->where('tahun', $tahun)
                ->delete();

            foreach ($bersih as $urutan => $a) {
                AlokasiShu::withoutGlobalScopes()->create([
                    'desa_id' => $desaId,
                    'tahun' => $tahun,
                    'nama' => $a['nama'],
                    'persen' => $a['persen'],
                    'urutan' => $urutan + 1,
                    'updated_by' => $userId,
                ]);
            }
        });
    }

    /**
     * @return array<int, array{nama: string, persen: float}>
     */
    public function standar(): array
    {
        return array_map(
            fn (array $a) => ['nama' => (string) $a['nama'], 'persen' => (float) $a['persen']],
            config('accounting.alokasi_shu', [])
        );
    }
}
