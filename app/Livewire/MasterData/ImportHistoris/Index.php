<?php

namespace App\Livewire\MasterData\ImportHistoris;

use App\Models\Akun;
use App\Models\UnitUsaha;
use App\Services\ImportHistorisService;
use App\Support\UnitAktif;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Impor data historis pemanfaat + pinjaman dari Excel LAPKEU UED-SP (sheet LPP USP / LPP-UEK).
 * Alur: unggah -> tinjau (ringkasan + kontrol + galat) -> tulis -> hasil.
 */
#[Layout('components.layouts.app', ['title' => 'Impor Data Historis'])]
class Index extends Component
{
    use WithFileUploads;

    public $uploadFile;

    public int $step = 1;

    public string $storedPath = '';

    public ?string $periode = null;

    public array $ringkasan = [];

    public array $kontrol = [];

    public array $galat = [];

    public ?int $unit_usaha_id = null;

    public ?int $akun_piutang_id = null;

    public ?int $akun_modal_id = null;

    public array $hasil = [];

    /** Kelompok nama mirip/senama yang perlu diverifikasi (lihat kandidatGanda). */
    public array $kelompokGanda = [];

    /**
     * Pilihan per nama pada kelompok "mirip":
     * kunci kelompok => [indeks anggota => indeks anggota tujuan, '' = orang sendiri]
     *
     * @var array<string, array<int, string>>
     */
    public array $tujuan = [];

    /** @var array<string, bool> kunci kelompok "senama" => orang berbeda */
    public array $pisah = [];

    public string $pesanError = '';

    public function mount(): void
    {
        Gate::authorize('admin_desa');

        $desaId = Auth::user()->desa_id;

        $this->unit_usaha_id = UnitAktif::id() ?? UnitUsaha::simpanPinjamUntuk($desaId)->id;

        $this->akun_piutang_id = Akun::aktif()
            ->where('tipe_akun', 'aset')
            ->where('nama_akun', 'like', '%Piutang%')
            ->orderBy('kode_akun')->value('id');

        $this->akun_modal_id = Akun::aktif()
            ->where('tipe_akun', 'ekuitas')
            ->where('nama_akun', 'like', '%Modal%')
            ->orderBy('kode_akun')->value('id');
    }

    public function updatedUploadFile(ImportHistorisService $service): void
    {
        $this->pesanError = '';
        $this->validate(
            ['uploadFile' => ['required', 'file', 'max:20480']],
            ['uploadFile.max' => 'Ukuran file maksimal 20 MB.'],
        );

        $ext = strtolower($this->uploadFile->getClientOriginalExtension());
        if (! in_array($ext, ['xls', 'xlsx'])) {
            $this->pesanError = 'File harus berformat Excel (.xls atau .xlsx).';
            $this->reset('uploadFile');

            return;
        }

        // Disk 'local' eksplisit: unggahan Livewire di mode test memakai disk
        // fake internal - tanpa ini file tersimpan di tempat berbeda dari
        // yang dibaca Storage::path().
        try {
            $stored = $this->uploadFile->storeAs(
                'import-historis',
                sprintf('desa-%d-%s.%s', Auth::user()->desa_id, now()->format('YmdHis'), $ext),
                'local',
            );
        } catch (\Throwable $e) {
            report($e);
            $stored = false;
        }

        // storeAs() mengembalikan false (bukan exception) bila folder storage
        // tidak dapat ditulis - tanpa cek ini properti string menerima false
        // dan Livewire melempar TypeError (tampil sebagai "server error").
        if (! is_string($stored) || $stored === '') {
            $this->reset('uploadFile');
            $this->pesanError = 'File tidak dapat disimpan di server (izin folder storage). Hubungi administrator sistem.';

            return;
        }
        $this->storedPath = $stored;

        try {
            $parsed = $service->parse(Storage::path($this->storedPath));
        } catch (\Throwable $e) {
            report($e);
            Storage::delete($this->storedPath);
            $this->reset('uploadFile', 'storedPath');
            $this->pesanError = $e->getMessage();

            return;
        }

        $this->periode = $parsed['periode'];
        $this->ringkasan = $parsed['ringkasan'];
        $this->kontrol = $parsed['kontrol'];
        $this->galat = $parsed['errors'];

        $this->kelompokGanda = $service->kandidatGanda(Auth::user()->desa_id, $parsed['rows']);
        $this->tujuan = [];
        $this->pisah = [];
        foreach ($this->kelompokGanda as $g) {
            if ($g['jenis'] === 'mirip') {
                $this->tujuan[$g['kunci']] = array_fill(0, count($g['anggota']), '');
            } else {
                $this->pisah[$g['kunci']] = false;
            }
        }

        $this->step = 2;
    }

    /**
     * "X sama dengan Y": pilihan diratakan ke nama akarnya supaya tidak
     * berantai, dan pilihan yang membuat lingkaran (Y sama dengan X)
     * menggantikan pilihan lama.
     */
    public function updatedTujuan($nilai, ?string $kunci = null): void
    {
        if ($kunci === null) {
            return;
        }
        [$grup, $indeks] = array_pad(explode('.', $kunci, 2), 2, null);
        $g = collect($this->kelompokGanda)->firstWhere('kunci', $grup);
        if (! $g || $indeks === null) {
            return;
        }

        $service = app(ImportHistorisService::class);
        $pilihan = $this->tujuan[$grup] ?? [];
        $i = (int) $indeks;

        if ($nilai !== '' && $nilai !== null) {
            $t = (int) $nilai;
            // Tujuan yang ternyata menunjuk balik ke nama ini dilepas dulu.
            if ($service->akar($g, array_replace($pilihan, [$i => '']), $t) === $i) {
                $pilihan[$t] = '';
            }
        }

        // Nama lain yang sebelumnya menunjuk ke nama ini ikut berpindah.
        $hasil = [];
        foreach ($g['anggota'] as $j => $_) {
            $akar = $service->akar($g, $pilihan, $j);
            $hasil[$j] = $akar === $j ? '' : (string) $akar;
        }
        $this->tujuan[$grup] = $hasil;
    }

    /** Perkiraan jumlah orang dari file setelah keputusan verifikasi nama. */
    public function getPerkiraanAnggotaProperty(): int
    {
        $service = app(ImportHistorisService::class);
        $jumlah = (int) ($this->ringkasan['jumlah_anggota'] ?? 0);
        foreach ($this->kelompokGanda as $g) {
            if ($g['jenis'] === 'mirip') {
                $jumlah += $service->selisihMirip($g, $this->tujuan[$g['kunci']] ?? []);
            } elseif (! empty($this->pisah[$g['kunci']])) {
                $jumlah += $g['selisih'];
            }
        }

        return $jumlah;
    }

    public function batal(): void
    {
        if ($this->storedPath !== '') {
            Storage::delete($this->storedPath);
        }
        $this->reset('uploadFile', 'storedPath', 'periode', 'ringkasan', 'kontrol', 'galat', 'hasil', 'pesanError', 'kelompokGanda', 'tujuan', 'pisah');
        $this->step = 1;
    }

    public function jalankan(ImportHistorisService $service): void
    {
        Gate::authorize('admin_desa');

        $this->validate([
            'unit_usaha_id' => ['required', 'exists:unit_usaha,id'],
            'akun_piutang_id' => ['required', 'exists:akun,id', 'different:akun_modal_id'],
            'akun_modal_id' => ['required', 'exists:akun,id'],
        ], [
            'unit_usaha_id.required' => 'Unit usaha harus dipilih.',
            'akun_piutang_id.required' => 'Akun piutang harus dipilih.',
            'akun_piutang_id.different' => 'Akun piutang dan akun modal tidak boleh sama.',
            'akun_modal_id.required' => 'Akun modal harus dipilih.',
        ]);

        if ($this->storedPath === '' || ! Storage::exists($this->storedPath)) {
            $this->pesanError = 'File unggahan tidak ditemukan. Silakan unggah ulang.';
            $this->step = 1;

            return;
        }

        try {
            $parsed = $service->parse(Storage::path($this->storedPath));

            $this->hasil = $service->import(
                desaId: Auth::user()->desa_id,
                parsed: $parsed,
                unitUsahaId: UnitAktif::id() ?? $this->unit_usaha_id,
                akunPiutangId: $this->akun_piutang_id,
                akunModalId: $this->akun_modal_id,
                userId: Auth::id(),
                keputusan: $service->keputusan($this->kelompokGanda, $this->tujuan, $this->pisah),
            );
        } catch (\Throwable $e) {
            report($e);
            $this->pesanError = 'Impor gagal dan seluruh perubahan dibatalkan: '.$e->getMessage();

            return;
        } finally {
            Storage::delete($this->storedPath);
            $this->storedPath = '';
        }

        $this->step = 3;
    }

    public function render()
    {
        $desaId = Auth::user()->desa_id;

        return view('livewire.master-data.import-historis.index', [
            'units' => UnitUsaha::where('desa_id', $desaId)->aktif()->orderBy('nama_unit')->get(),
            'akunAset' => Akun::aktif()->where('tipe_akun', 'aset')->orderBy('kode_akun')->get(),
            'akunEkuitas' => Akun::aktif()->where('tipe_akun', 'ekuitas')->orderBy('kode_akun')->get(),
        ]);
    }
}
