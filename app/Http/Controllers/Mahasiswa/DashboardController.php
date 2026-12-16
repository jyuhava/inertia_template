<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Krs;
use App\Models\LmsAssignmentSubmission;
use App\Models\Mahasiswa;
use App\Models\Penilaian;
use App\Models\PeriodeKrs;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $mahasiswa = Mahasiswa::with('prodi')->where('user_id', $user->id)->first();

        if (! $mahasiswa) {
            return redirect('/')->with('error', 'Data mahasiswa tidak ditemukan.');
        }

        $periodeAktif = PeriodeKrs::aktif()
            ->with(['tahunAjaran', 'semester'])
            ->first();

        $krsAktif = collect();
        $krsSummary = [
            'disetujui' => 0,
            'menunggu' => 0,
            'ditolak' => 0,
            'dibatalkan' => 0,
        ];
        $todaySchedule = [];
        $attendanceRate = 0;

        if ($periodeAktif) {
            $krsAktif = Krs::with(['jadwalKuliah.mataKuliah', 'jadwalKuliah.dosen', 'jadwalKuliah.lmsCourse'])
                ->where('mahasiswa_id', $mahasiswa->id)
                ->where('periode_krs_id', $periodeAktif->id)
                ->get();

            $krsSummary = [
                'disetujui' => $krsAktif->where('status', 'disetujui')->count(),
                'menunggu' => $krsAktif->where('status', 'menunggu_persetujuan')->count(),
                'ditolak' => $krsAktif->where('status', 'ditolak')->count(),
                'dibatalkan' => $krsAktif->where('status', 'dibatalkan')->count(),
            ];

            $hariIni = Str::ucfirst(now()->locale('id')->dayName);

            $todaySchedule = $krsAktif
                ->filter(function ($krs) use ($hariIni) {
                    return in_array($krs->status, ['disetujui', 'diambil'], true)
                        && $krs->jadwalKuliah
                        && $krs->jadwalKuliah->hari === $hariIni;
                })
                ->sortBy(fn ($krs) => $krs->jadwalKuliah->jam_mulai?->format('H:i') ?? '99:99')
                ->values()
                ->map(function ($krs) {
                    $jadwal = $krs->jadwalKuliah;

                    return [
                        'id' => $krs->id,
                        'mata_kuliah' => $jadwal->mataKuliah->nama_mata_kuliah ?? '-',
                        'kode' => $jadwal->mataKuliah->kode_mata_kuliah ?? '-',
                        'sks' => $jadwal->mataKuliah->sks ?? 0,
                        'dosen' => $jadwal->dosen->nama_lengkap ?? '-',
                        'ruangan' => $jadwal->ruangan ?? '-',
                        'jam_mulai' => $jadwal->jam_mulai?->format('H:i') ?? '-',
                        'jam_selesai' => $jadwal->jam_selesai?->format('H:i') ?? '-',
                    ];
                })
                ->all();

            $attendanceRate = Absensi::where('mahasiswa_id', $mahasiswa->id)
                ->where('periode_krs_id', $periodeAktif->id)
                ->selectRaw("COALESCE(ROUND(AVG(CASE WHEN status = 'hadir' THEN 100 ELSE 0 END), 1), 0) as rate")
                ->value('rate') ?? 0;
        }

        $approvedKrs = Krs::with('jadwalKuliah.mataKuliah')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('status', 'disetujui')
            ->get();

        // Preload penilaian sekali jalan (menghindari N+1 dari akses per KRS).
        $penilaianByKrs = Penilaian::where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('jadwal_kuliah_id', $approvedKrs->pluck('jadwal_kuliah_id')->unique())
            ->get()
            ->keyBy(fn ($p) => $p->jadwal_kuliah_id.'|'.$p->periode_krs_id);

        foreach ($approvedKrs as $krs) {
            $krs->setRelation('penilaian', $penilaianByKrs->get($krs->jadwal_kuliah_id.'|'.$krs->periode_krs_id));
        }

        $totalSksLulus = 0;
        $totalSksIpk = 0;
        $totalMutuIpk = 0;
        foreach ($approvedKrs as $krs) {
            $penilaian = $krs->penilaian;
            if (! $penilaian || $penilaian->nilai_akhir === null) {
                continue;
            }

            $nilaiAkhir = (float) $penilaian->nilai_akhir;
            $sks = (int) ($krs->jadwalKuliah->mataKuliah->sks ?? 0);

            if ($nilaiAkhir >= 50) {
                $totalSksLulus += $sks;
            }

            $bobot = $this->nilaiKeBobot($nilaiAkhir);
            $totalSksIpk += $sks;
            $totalMutuIpk += $bobot * $sks;
        }

        $ipk = $totalSksIpk > 0 ? round($totalMutuIpk / $totalSksIpk, 2) : 0;

        $recentScores = Penilaian::with(['jadwalKuliah.mataKuliah', 'periodeKrs.semester'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereNotNull('nilai_akhir')
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'mata_kuliah' => $item->jadwalKuliah->mataKuliah->nama_mata_kuliah ?? '-',
                    'kode' => $item->jadwalKuliah->mataKuliah->kode_mata_kuliah ?? '-',
                    'nilai_akhir' => $item->nilai_akhir,
                    'nilai_huruf' => $item->nilai_huruf ?: $this->nilaiKeHuruf((float) $item->nilai_akhir),
                    'status' => $item->status,
                    'updated_at' => $item->updated_at?->format('d M Y H:i'),
                ];
            });

        // Nilai tugas LMS yang sudah dinilai dosen — ditampilkan di beranda
        // tepat di atas "Jadwal Hari Ini" sebagai pembaruan terbaru.
        $recentLmsGrades = LmsAssignmentSubmission::with([
            'assignment.chapter.course.jadwalKuliah.mataKuliah',
            'assignment.chapter.course.jadwalKuliah.dosen',
        ])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereNotNull('grade')
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(function ($submission) {
                $assignment = $submission->assignment;
                $course = $assignment?->chapter?->course;
                $jadwal = $course?->jadwalKuliah;

                return [
                    'id' => $submission->id,
                    'judul' => $assignment->title ?? 'Tugas',
                    'mata_kuliah' => $jadwal->mataKuliah->nama_mata_kuliah ?? '-',
                    'kode' => $jadwal->mataKuliah->kode_mata_kuliah ?? '-',
                    'dosen' => $jadwal->dosen->nama_lengkap ?? '-',
                    'komponen' => $assignment->komponen ?? 'harian',
                    'grade' => $submission->grade,
                    'feedback' => $submission->feedback,
                    'dinilai_pada' => $submission->updated_at?->translatedFormat('d M Y H:i'),
                    'lms_course_id' => $course->id ?? null,
                ];
            });

        $lmsCount = $krsAktif
            ->filter(function ($krs) {
                return in_array($krs->status, ['disetujui', 'diambil'], true)
                    && $krs->jadwalKuliah
                    && $krs->jadwalKuliah->lmsCourse;
            })
            ->count();

        $activeKrsApprovedOrTaken = $krsAktif->filter(function ($krs) {
            return in_array($krs->status, ['disetujui', 'diambil'], true);
        });

        $totalSksAktif = $activeKrsApprovedOrTaken->sum(function ($krs) {
            return $krs->jadwalKuliah->mataKuliah->sks ?? 0;
        });

        return Inertia::render('Mahasiswa/Dashboard', [
            'profile' => [
                'nama_lengkap' => $mahasiswa->nama_lengkap,
                'nim' => $mahasiswa->nim,
                'angkatan' => $mahasiswa->angkatan,
                'status' => $mahasiswa->status,
                'prodi' => $mahasiswa->prodi?->nama_prodi ?? $mahasiswa->program_studi,
            ],
            'periodeAktif' => $periodeAktif ? [
                'nama' => $periodeAktif->nama_periode,
                'tahun_ajaran' => $periodeAktif->tahunAjaran?->nama_tahun_ajaran,
                'semester' => $periodeAktif->semester?->nama_semester,
                'tanggal_mulai' => $periodeAktif->tanggal_mulai?->format('d M Y'),
                'tanggal_selesai' => $periodeAktif->tanggal_selesai?->format('d M Y'),
            ] : null,
            'stats' => [
                'total_sks_aktif' => $totalSksAktif,
                'mata_kuliah_aktif' => $activeKrsApprovedOrTaken->count(),
                'total_sks_lulus' => $totalSksLulus,
                'ipk' => $ipk,
                'kehadiran' => (float) $attendanceRate,
                'lms_course_count' => $lmsCount,
            ],
            'krsSummary' => $krsSummary,
            'todaySchedule' => $todaySchedule,
            'recentScores' => $recentScores,
            'recentLmsGrades' => $recentLmsGrades,
        ]);
    }

    private function nilaiKeBobot(float $nilai): float
    {
        if ($nilai >= 85) {
            return 4.0;
        }
        if ($nilai >= 80) {
            return 3.7;
        }
        if ($nilai >= 75) {
            return 3.3;
        }
        if ($nilai >= 70) {
            return 3.0;
        }
        if ($nilai >= 65) {
            return 2.7;
        }
        if ($nilai >= 60) {
            return 2.3;
        }
        if ($nilai >= 55) {
            return 2.0;
        }
        if ($nilai >= 50) {
            return 1.7;
        }
        if ($nilai >= 45) {
            return 1.3;
        }
        if ($nilai >= 40) {
            return 1.0;
        }
        return 0.0;
    }

    private function nilaiKeHuruf(float $nilai): string
    {
        if ($nilai >= 85) {
            return 'A';
        }
        if ($nilai >= 80) {
            return 'A-';
        }
        if ($nilai >= 75) {
            return 'B+';
        }
        if ($nilai >= 70) {
            return 'B';
        }
        if ($nilai >= 65) {
            return 'B-';
        }
        if ($nilai >= 60) {
            return 'C+';
        }
        if ($nilai >= 55) {
            return 'C';
        }
        if ($nilai >= 50) {
            return 'C-';
        }
        if ($nilai >= 45) {
            return 'D+';
        }
        if ($nilai >= 40) {
            return 'D';
        }
        return 'E';
    }
}
