<?php

namespace App\Http\Middleware;

use App\Support\UnitAktif;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna tingkat desa sudah berada di konteks yang sesuai.
 *
 * Parameter:
 * - semua          : unit apa pun atau konteks BUMDes
 * - unit           : harus unit tertentu (bukan BUMDes)
 * - simpan_pinjam  : harus unit simpan pinjam
 * - bumdes         : harus konteks BUMDes
 * - pilih          : halaman masuk (dashboard) - tampilkan layar pilih unit
 *                    bila belum memilih
 *
 * Membuka halaman lewat tautan langsung tanpa memilih unit: bila unit
 * simpan pinjam bisa dimasuki, otomatis dipilih.
 */
class PastikanUnit
{
    public function handle(Request $request, Closure $next, string $syarat = 'semua'): Response
    {
        $user = $request->user();
        if (! $user || ! $user->pakaiKonteksUnit()) {
            return $next($request);
        }

        if (! UnitAktif::sudahDipilih()) {
            if ($syarat === 'pilih' || $syarat === 'bumdes') {
                return redirect()->route('pilih-unit');
            }
            $usp = UnitAktif::daftarUntuk($user)->first(fn ($u) => $u->isSimpanPinjam() && UnitAktif::bolehMasuk($user, $u));
            if (! $usp) {
                return redirect()->route('pilih-unit');
            }
            UnitAktif::pilih($usp->id);
        }

        $unit = UnitAktif::get();
        $cocok = match ($syarat) {
            'unit' => $unit !== null,
            'simpan_pinjam' => $unit?->isSimpanPinjam() === true,
            'bumdes' => UnitAktif::isBumdes(),
            default => true,
        };

        if (! $cocok) {
            return redirect()->route('pilih-unit')->with(
                'pesan_unit',
                $syarat === 'bumdes'
                    ? 'Halaman itu ada di BUMDes (semua unit). Pilih kartu BUMDes.'
                    : 'Halaman itu milik unit simpan pinjam. Pilih unitnya terlebih dahulu.'
            );
        }

        return $next($request);
    }
}
