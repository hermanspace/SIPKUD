<?php

namespace App\Livewire\Concerns;

use App\Support\UnitAktif;

/**
 * Saat pengguna bekerja di dalam satu unit usaha, filter unit pada halaman
 * laporan/periode dikunci ke unit aktif (tidak bisa diganti lewat URL atau
 * permintaan Livewire). Di konteks BUMDes (semua unit) atau bagi pengguna
 * kabupaten/kecamatan, pilihan unit tetap bebas.
 *
 * Komponen boleh mengganti nama properti lewat $propertiUnit.
 */
trait KunciUnitAktif
{
    public function mountKunciUnitAktif(): void
    {
        $this->terapkanUnitAktif();
    }

    public function updatedKunciUnitAktif(string $nama): void
    {
        if ($nama === $this->namaPropertiUnit()) {
            $this->terapkanUnitAktif();
        }
    }

    protected function terapkanUnitAktif(): void
    {
        if ($id = UnitAktif::id()) {
            $this->{$this->namaPropertiUnit()} = $id;
        }
    }

    protected function namaPropertiUnit(): string
    {
        return property_exists($this, 'propertiUnit') ? $this->propertiUnit : 'unitUsahaId';
    }
}
