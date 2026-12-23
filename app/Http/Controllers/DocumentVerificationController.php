<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\JadwalKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\PeriodeKrs;
use App\Models\StudentStudyResult;
use App\Services\Academic\KhsDataService;
use Illuminate\Http\Request;

/**
 * Verifikasi publik dokumen akademik melalui QR code.
 *
 * Semua parameter dibaca dari query string, lalu dicocokkan ulang dengan
 * data di database. Data mahasiswa hanya ditampilkan jika dokumen valid.
 */
class DocumentVerificationController extends Controller
{
    public function __construct(private KhsDataService $khsData) {}

    public function khs(Request $request)
    {
        $doc = $this->text($request, 'doc');
        $nim = $this->text($request, 'nim');
        $ips = $this->number($request, 'ips');
        $ipk = $this->number($request, 'ipk');

        $base = $this->base('Kartu Hasil Studi (KHS)', 'KHS', $doc);

        if (
            $request->query('status') !== 'VALID'
            || $ips === null || $ipk === null
            || ! preg_match('/^KHS-(.+)-(\d+)$/', (string) $doc, $matches)
            || $matches[1] !== $nim
        ) {
            return $this->respond($base, 'Parameter verifikasi tidak lengkap atau format dokumen tidak dikenali.');
        }

        $mahasiswa = Mahasiswa::with('prodi')->where('nim', $nim)->first();
        $periode = PeriodeKrs::with(['semester', 'tahunAjaran'])->find((int) $matches[2]);

        if (! $mahasiswa || ! $periode) {
            return $this->respond($base, 'Dokumen tidak ditemukan atau data tidak sesuai dengan catatan akademik.');
        }

        // Sumber resmi: snapshot KHS terbit (halaman mahasiswa) dan/atau
        // perhitungan langsung dari KRS + penilaian (halaman admin/PDF).
        $published = StudentStudyResult::where([
            'mahasiswa_id' => $mahasiswa->id,
            'periode_krs_id' => $periode->id,
        ])->whereIn('status', ['published', 'locked'])->first();

        $matched = null;
        if (
            $published
            && $this->close((float) $published->semester_gpa, $ips)
            && $this->close((float) $published->cumulative_gpa, $ipk)
        ) {
            $matched = [
                'ips' => (float) $published->semester_gpa,
                'ipk' => (float) $published->cumulative_gpa,
                'sks' => (float) $published->total_credits,
            ];
        } else {
            $live = $this->khsData->forStudent($mahasiswa, $periode);
            if ($this->close((float) $live['ips'], $ips) && $this->close((float) $live['ipk'], $ipk)) {
                $matched = [
                    'ips' => (float) $live['ips'],
                    'ipk' => (float) $live['ipk'],
                    'sks' => (float) $live['totalSks'],
                ];
            }
        }

        if (! $matched) {
            return $this->respond($base, 'Data pada QR code tidak cocok dengan catatan akademik di sistem.');
        }

        return $this->respondValid($base, $mahasiswa, $periode, [
            ['label' => 'Indeks Prestasi Semester (IPS)', 'value' => number_format($matched['ips'], 2)],
            ['label' => 'Indeks Prestasi Kumulatif (IPK)', 'value' => number_format($matched['ipk'], 2)],
            ['label' => 'Total SKS', 'value' => $this->trimNumber($matched['sks']).' SKS'],
        ]);
    }

    public function krs(Request $request)
    {
        $doc = $this->text($request, 'doc');
        $nim = $this->text($request, 'nim');
        $sks = $this->number($request, 'sks');

        $base = $this->base('Kartu Rencana Studi (KRS)', 'KRS', $doc);

        if (
            $request->query('status') !== 'APPROVED'
            || $sks === null
            || ! preg_match('/^KRS-(.+)-(\d+|AKTIF)$/', (string) $doc, $matches)
            || $matches[1] !== $nim
        ) {
            return $this->respond($base, 'Parameter verifikasi tidak lengkap atau format dokumen tidak dikenali.');
        }

        $mahasiswa = Mahasiswa::with('prodi')->where('nim', $nim)->first();
        $periode = $matches[2] === 'AKTIF'
            ? PeriodeKrs::aktif()->with(['semester', 'tahunAjaran'])->first()
            : PeriodeKrs::with(['semester', 'tahunAjaran'])->find((int) $matches[2]);

        if (! $mahasiswa || ! $periode) {
            return $this->respond($base, 'Dokumen tidak ditemukan atau data tidak sesuai dengan catatan akademik.');
        }

        $krsList = Krs::with(['jadwalKuliah.mataKuliah'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('periode_krs_id', $periode->id)
            ->whereIn('status', ['diambil', 'disetujui'])
            ->get();

        $totalSks = $krsList->sum(fn ($krs) => (int) ($krs->jadwalKuliah?->mataKuliah?->sks ?? 0));

        if ($krsList->isEmpty() || ! $this->close((float) $totalSks, $sks, 0.01)) {
            return $this->respond($base, 'Data pada QR code tidak cocok dengan catatan akademik di sistem.');
        }

        return $this->respondValid($base, $mahasiswa, $periode, [
            ['label' => 'Total SKS Diambil', 'value' => $totalSks.' SKS'],
            ['label' => 'Jumlah Mata Kuliah', 'value' => $krsList->count().' mata kuliah'],
            ['label' => 'Status Pengajuan', 'value' => 'Disetujui / Sah'],
        ]);
    }

    public function absensi(Request $request)
    {
        $doc = $this->text($request, 'doc');
        $nim = $this->text($request, 'nim');
        $avg = $this->number($request, 'avg');

        $base = $this->base('Rekap Kehadiran Mahasiswa', 'ABS', $doc);

        if (
            $request->query('status') !== 'VALID'
            || $avg === null
            || ! preg_match('/^ABS-(.+)-(\d+)$/', (string) $doc, $matches)
            || $matches[1] !== $nim
        ) {
            return $this->respond($base, 'Parameter verifikasi tidak lengkap atau format dokumen tidak dikenali.');
        }

        $mahasiswa = Mahasiswa::with('prodi')->where('nim', $nim)->first();
        $periode = PeriodeKrs::with(['semester', 'tahunAjaran'])->find((int) $matches[2]);

        if (! $mahasiswa || ! $periode) {
            return $this->respond($base, 'Dokumen tidak ditemukan atau data tidak sesuai dengan catatan akademik.');
        }

        // Rumus sama dengan Mahasiswa\AbsensiController::cetak().
        $krsList = Krs::with(['jadwalKuliah'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('periode_krs_id', $periode->id)
            ->whereIn('status', ['disetujui', 'diambil'])
            ->get();

        $absensiByJadwal = Absensi::where('mahasiswa_id', $mahasiswa->id)
            ->where('periode_krs_id', $periode->id)
            ->get()
            ->groupBy('jadwal_kuliah_id');

        $percentages = $krsList->map(function ($krs) use ($absensiByJadwal) {
            $jadwal = $krs->jadwalKuliah;
            if (! $jadwal) {
                return null;
            }

            $rows = $absensiByJadwal->get($jadwal->id, collect());
            $total = $rows->count();
            $hadir = $rows->where('status', 'hadir')->count();

            return $total > 0 ? round(($hadir / $total) * 100, 1) : 0;
        })->filter(fn ($value) => $value !== null)->values();

        $expectedAvg = $percentages->count() > 0 ? round($percentages->avg(), 1) : 0;

        if ($percentages->isEmpty() || ! $this->close((float) $expectedAvg, $avg, 0.05)) {
            return $this->respond($base, 'Data pada QR code tidak cocok dengan catatan akademik di sistem.');
        }

        return $this->respondValid($base, $mahasiswa, $periode, [
            ['label' => 'Rata-Rata Kehadiran', 'value' => number_format($expectedAvg, 1).'%'],
            ['label' => 'Jumlah Mata Kuliah', 'value' => $percentages->count().' mata kuliah'],
        ]);
    }

    public function absensiDetail(Request $request)
    {
        $doc = $this->text($request, 'doc');
        $nim = $this->text($request, 'nim');
        $mk = $this->text($request, 'mk');
        $pct = $this->number($request, 'pct');
        $periodeId = $this->number($request, 'periode');

        $base = $this->base('Detail Kehadiran Mata Kuliah', 'ABS-DTL', $doc);

        if (
            $request->query('status') !== 'VALID'
            || $pct === null || ! $mk
            || ! preg_match('/^ABS-DTL-(.+)-(\d+)$/', (string) $doc, $matches)
            || $matches[1] !== $nim
        ) {
            return $this->respond($base, 'Parameter verifikasi tidak lengkap atau format dokumen tidak dikenali.');
        }

        $mahasiswa = Mahasiswa::with('prodi')->where('nim', $nim)->first();
        $jadwal = JadwalKuliah::with(['mataKuliah', 'dosen', 'semester'])->find((int) $matches[2]);

        if (! $mahasiswa || ! $jadwal) {
            return $this->respond($base, 'Dokumen tidak ditemukan atau data tidak sesuai dengan catatan akademik.');
        }

        $krsQuery = Krs::where('mahasiswa_id', $mahasiswa->id)
            ->where('jadwal_kuliah_id', $jadwal->id)
            ->whereIn('status', ['disetujui', 'diambil']);

        if ($periodeId !== null) {
            $periode = PeriodeKrs::with(['semester', 'tahunAjaran'])->find((int) $periodeId);
            $hasKrs = $periode ? (clone $krsQuery)->where('periode_krs_id', $periode->id)->exists() : false;
        } else {
            // Kompatibilitas QR lama yang belum membawa parameter periode:
            // CetakDetail memakai periode aktif bila ada, lalu fallback ke
            // periode terakhir mahasiswa mengambil mata kuliah ini.
            $active = PeriodeKrs::aktif()->with(['semester', 'tahunAjaran'])->first();
            if ($active && (clone $krsQuery)->where('periode_krs_id', $active->id)->exists()) {
                $periode = $active;
                $hasKrs = true;
            } else {
                $periodeId = (clone $krsQuery)->orderByDesc('periode_krs_id')->value('periode_krs_id');
                $periode = $periodeId ? PeriodeKrs::with(['semester', 'tahunAjaran'])->find($periodeId) : null;
                $hasKrs = $periode !== null;
            }
        }

        if (! $periode || ! $hasKrs) {
            return $this->respond($base, 'Dokumen tidak ditemukan atau data tidak sesuai dengan catatan akademik.');
        }

        // Rumus sama dengan Mahasiswa\AbsensiController::cetakDetail().
        $absensiQuery = Absensi::where('mahasiswa_id', $mahasiswa->id)
            ->where('jadwal_kuliah_id', $jadwal->id)
            ->where('periode_krs_id', $periode->id);

        $total = (clone $absensiQuery)->count();
        $hadir = (clone $absensiQuery)->where('status', 'hadir')->count();
        $expectedPct = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;

        if (
            $jadwal->mataKuliah?->kode_mata_kuliah !== $mk
            || ! $this->close((float) $expectedPct, $pct, 0.05)
        ) {
            return $this->respond($base, 'Data pada QR code tidak cocok dengan catatan akademik di sistem.');
        }

        return $this->respondValid($base, $mahasiswa, $periode, [
            ['label' => 'Mata Kuliah', 'value' => ($jadwal->mataKuliah?->kode_mata_kuliah ?? '-').' - '.($jadwal->mataKuliah?->nama_mata_kuliah ?? '-')],
            ['label' => 'Dosen Pengampu', 'value' => $jadwal->dosen?->nama_lengkap ?? '-'],
            ['label' => 'Persentase Kehadiran', 'value' => number_format($expectedPct, 1).'% ('.$hadir.' dari '.$total.' pertemuan)'],
        ]);
    }

    private function respond(array $base, ?string $reason = null): \Illuminate\Http\Response
    {
        return response()->view('verify.document', array_merge($base, [
            'valid' => $reason === null,
            'reason' => $reason,
        ]));
    }

    private function respondValid(array $base, Mahasiswa $mahasiswa, PeriodeKrs $periode, array $fields): \Illuminate\Http\Response
    {
        return response()->view('verify.document', array_merge($base, [
            'valid' => true,
            'reason' => null,
            'student' => [
                'nama' => $mahasiswa->nama_lengkap,
                'nim' => $mahasiswa->nim,
                'prodi' => $mahasiswa->prodi?->nama_prodi ?? $mahasiswa->program_studi ?? '-',
            ],
            'period' => [
                'semester' => $periode->semester?->nama_semester ?? '-',
                'tahun_ajaran' => $periode->tahunAjaran?->nama_tahun_ajaran ?? '-',
                'nama' => $periode->nama_periode ?? '-',
            ],
            'fields' => $fields,
        ]));
    }

    private function base(string $title, string $code, ?string $doc): array
    {
        return [
            'title' => $title,
            'code' => $code,
            'docId' => $doc ?: '-',
            'verifiedAt' => now()->format('d/m/Y H:i').' WIB',
            'valid' => false,
            'reason' => null,
            'student' => null,
            'period' => null,
            'fields' => [],
        ];
    }

    private function text(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : null;
    }

    private function number(Request $request, string $key): ?float
    {
        $value = $this->text($request, $key);

        return $value !== null && is_numeric($value) ? (float) $value : null;
    }

    private function close(float $expected, float $actual, float $epsilon = 0.005): bool
    {
        return abs($expected - $actual) <= $epsilon;
    }

    private function trimNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
