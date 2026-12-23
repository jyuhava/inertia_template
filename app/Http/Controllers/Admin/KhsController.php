<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\PeriodeKrs;
use App\Models\Krs;
use App\Models\Penilaian;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Inertia\Inertia;

class KhsController extends Controller
{
    /**
     * Tampilkan daftar mahasiswa untuk melihat KHS
     */
    public function studentList(Request $request)
    {
        $query = Mahasiswa::with(['prodi'])->orderBy('created_at', 'desc');

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nim', 'like', "%{$search}%")
                  ->orWhere('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('program_studi', 'like', "%{$search}%")
                  ->orWhereHas('prodi', function ($prodiQuery) use ($search) {
                      $prodiQuery->where('nama_prodi', 'like', "%{$search}%")
                                 ->orWhere('kode_prodi', 'like', "%{$search}%");
                  });
            });
        }

        $mahasiswas = $query->paginate(10)->withQueryString();

        return Inertia::render('Admin/Khs/StudentList', [
            'mahasiswas' => $mahasiswas,
            'filters' => $request->only(['search']),
        ]);
    }

    /**
     * Tampilkan daftar semester/KHS mahasiswa
     */
    public function index(Mahasiswa $mahasiswa)
    {
        $mahasiswa->load('prodi');

        // Get semua periode KRS yang pernah diambil mahasiswa
        $periodeKrs = PeriodeKrs::whereHas('krs', function($query) use ($mahasiswa) {
            $query->where('mahasiswa_id', $mahasiswa->id)
                  ->whereIn('status', ['disetujui']);
        })->with('semester', 'tahunAjaran')
          ->orderBy('created_at', 'desc')
          ->get();

        // Hitung IPK keseluruhan
        $ipk = $this->hitungIPK($mahasiswa->id);

        return Inertia::render('Admin/Khs/Index', [
            'mahasiswa' => $mahasiswa,
            'periodeKrs' => $periodeKrs,
            'ipk' => $ipk,
        ]);
    }

    /**
     * Data KHS satu periode, dipakai bersama oleh Detail, Cetak, dan PDF.
     */
    private function khsData(Mahasiswa $mahasiswa, PeriodeKrs $periodeKrs): array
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
     * Tampilkan detail KHS untuk periode tertentu
     */
    public function show(Mahasiswa $mahasiswa, PeriodeKrs $periodeKrs)
    {
        return Inertia::render('Admin/Khs/Show', $this->khsData($mahasiswa, $periodeKrs));
    }

    /**
     * Pratinjau cetak KHS. Sengaja memakai PDF yang sama dengan unduhan
     * (hanya inline) supaya hasil preview dan file unduhan identik.
     */
    public function print(Mahasiswa $mahasiswa, PeriodeKrs $periodeKrs)
    {
        return $this->khsPdf($mahasiswa, $periodeKrs, inline: true);
    }

    /**
     * Unduh KHS sebagai file PDF.
     */
    public function downloadPdf(Mahasiswa $mahasiswa, PeriodeKrs $periodeKrs)
    {
        return $this->khsPdf($mahasiswa, $periodeKrs, inline: false);
    }

    private function khsPdf(Mahasiswa $mahasiswa, PeriodeKrs $periodeKrs, bool $inline)
    {
        $data = $this->khsData($mahasiswa, $periodeKrs);
        $data['tanggalCetak'] = now()->format('d/m/Y');
        $data['docId'] = 'KHS-'.$mahasiswa->nim.'-'.$periodeKrs->id;
        $ips = (float) $data['ips'];
        $data['maxSksNextSemester'] = $ips >= 3 ? 24 : ($ips >= 2.5 ? 21 : ($ips >= 2 ? 18 : 15));
        $data['qrDataUri'] = $this->qrDataUri(
            'https://alwafi.ac.id/verify/khs?doc='.$data['docId']
            .'&nim='.$mahasiswa->nim
            .'&ips='.$data['ips']
            .'&ipk='.$data['ipk']
            .'&status=VALID'
        );

        $fileName = 'KHS_'.$mahasiswa->nim.'_'.($periodeKrs->nama_periode ?: $periodeKrs->id).'.pdf';
        $fileName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $fileName);

        $pdf = Pdf::loadView('pdf.khs', $data)->setPaper('a4', 'portrait');

        return $inline ? $pdf->stream($fileName) : $pdf->download($fileName);
    }

    /**
     * QR verifikasi dokumen (SVG data URI) agar bisa disematkan ke PDF dompdf
     * tanpa bergantung pada ekstensi GD.
     */
    private function qrDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($payload);
    }

    /**
     * Hitung nilai huruf berdasarkan nilai angka
     */
    private function hitungNilaiHuruf($nilaiAngka)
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
     * Hitung bobot nilai berdasarkan nilai angka
     */
    private function hitungBobot($nilaiAngka)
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

    /**
     * Hitung IPK mahasiswa sampai periode tertentu
     */
    private function hitungIPK($mahasiswaId, $sampaiPeriodeId = null)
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
}
