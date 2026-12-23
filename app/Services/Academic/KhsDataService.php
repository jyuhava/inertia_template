<?php

namespace App\Services\Academic;

use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\PeriodeKrs;

/**
 * Perhitungan KHS gaya lama (langsung dari KRS + penilaian) yang dipakai
 * halaman admin, ekspor PDF, dan halaman verifikasi publik.
 */
class KhsDataService
{
    /**
     * Data KHS satu periode untuk mahasiswa.
     */
    public function forStudent(Mahasiswa $mahasiswa, PeriodeKrs $periodeKrs): array
    {
        $mahasiswa->load('prodi');

        $krsList = Krs::with(['jadwalKuliah.mataKuliah'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('periode_krs_id', $periodeKrs->id)
            ->whereIn('status', ['disetujui'])
            ->get();

        // Preload penilaian sekali jalan (menghindari N+1).
        $penilaianByKrs = Penilaian::where('mahasiswa_id', $mahasiswa->id)
            ->where('periode_krs_id', $periodeKrs->id)
            ->get()
            ->keyBy('jadwal_kuliah_id');

        $krs = $krsList->map(function ($krs) use ($penilaianByKrs) {
            $mataKuliah = $krs->jadwalKuliah?->mataKuliah;
            if (! $mataKuliah) {
                return null;
            }

            $penilaian = $penilaianByKrs->get($krs->jadwal_kuliah_id);

            return [
                'kode_mata_kuliah' => $mataKuliah->kode_mata_kuliah,
                'nama_mata_kuliah' => $mataKuliah->nama_mata_kuliah,
                'sks' => $mataKuliah->sks,
                'nilai_angka' => $penilaian ? $penilaian->nilai_akhir : null,
                'nilai_huruf' => $penilaian ? $this->hitungNilaiHuruf($penilaian->nilai_akhir) : '-',
                'bobot' => $penilaian ? $this->hitungBobot($penilaian->nilai_akhir) : 0,
                'mutu' => $penilaian ? ($this->hitungBobot($penilaian->nilai_akhir) * $mataKuliah->sks) : 0,
            ];
        })->filter()->values();

        $totalSks = $krs->sum('sks');
        $totalMutu = $krs->sum('mutu');
        $ips = $totalSks > 0 ? round($totalMutu / $totalSks, 2) : 0;
        $ipk = $this->hitungIPK($mahasiswa->id, $periodeKrs->id);

        $periodeKrs->load('semester', 'tahunAjaran');

        return [
            'mahasiswa' => $mahasiswa,
            'periodeKrs' => $periodeKrs,
            'krs' => $krs,
            'ips' => $ips,
            'ipk' => $ipk,
            'totalSks' => $totalSks,
            'totalMutu' => $totalMutu,
        ];
    }

    /**
     * Hitung IPK mahasiswa sampai periode tertentu.
     */
    public function hitungIPK($mahasiswaId, $sampaiPeriodeId = null)
    {
        $query = Krs::with('jadwalKuliah.mataKuliah')
            ->where('mahasiswa_id', $mahasiswaId)
            ->whereIn('status', ['disetujui']);

        if ($sampaiPeriodeId) {
            // Get semua periode sampai periode yang ditentukan
            $periodeIds = PeriodeKrs::where('id', '<=', $sampaiPeriodeId)
                ->pluck('id');
            $query->whereIn('periode_krs_id', $periodeIds);
        }

        $allKrs = $query->get();

        // Preload penilaian sekali jalan (menghindari N+1).
        $penilaianByKrs = Penilaian::where('mahasiswa_id', $mahasiswaId)
            ->whereNotNull('nilai_akhir')
            ->get()
            ->keyBy(fn ($p) => $p->jadwal_kuliah_id.'|'.$p->periode_krs_id);

        $totalSks = 0;
        $totalMutu = 0;

        foreach ($allKrs as $krs) {
            $penilaian = $penilaianByKrs->get($krs->jadwal_kuliah_id.'|'.$krs->periode_krs_id);

            if (! $penilaian) {
                continue;
            }

            $sks = (int) ($krs->jadwalKuliah?->mataKuliah?->sks ?? 0);
            $bobot = $this->hitungBobot($penilaian->nilai_akhir);

            $totalSks += $sks;
            $totalMutu += ($bobot * $sks);
        }

        return $totalSks > 0 ? round($totalMutu / $totalSks, 2) : 0;
    }

    /**
     * Hitung nilai huruf berdasarkan nilai angka.
     */
    public function hitungNilaiHuruf($nilaiAngka)
    {
        if ($nilaiAngka >= 85) return 'A';
        if ($nilaiAngka >= 80) return 'A-';
        if ($nilaiAngka >= 75) return 'B+';
        if ($nilaiAngka >= 70) return 'B';
        if ($nilaiAngka >= 65) return 'B-';
        if ($nilaiAngka >= 60) return 'C+';
        if ($nilaiAngka >= 55) return 'C';
        if ($nilaiAngka >= 50) return 'C-';
        if ($nilaiAngka >= 45) return 'D+';
        if ($nilaiAngka >= 40) return 'D';
        return 'E';
    }

    /**
     * Hitung bobot nilai berdasarkan nilai angka.
     */
    public function hitungBobot($nilaiAngka)
    {
        if ($nilaiAngka >= 85) return 4.0;
        if ($nilaiAngka >= 80) return 3.7;
        if ($nilaiAngka >= 75) return 3.3;
        if ($nilaiAngka >= 70) return 3.0;
        if ($nilaiAngka >= 65) return 2.7;
        if ($nilaiAngka >= 60) return 2.3;
        if ($nilaiAngka >= 55) return 2.0;
        if ($nilaiAngka >= 50) return 1.7;
        if ($nilaiAngka >= 45) return 1.3;
        if ($nilaiAngka >= 40) return 1.0;
        return 0.0;
    }
}
