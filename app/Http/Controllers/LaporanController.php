<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\CalonMahasiswa;
use App\Models\Dosen;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\PeriodeKrs;
use App\Models\StudentStudyResult;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pusat laporan ringkas per role. Halaman ini tidak menyimpan data apa pun;
 * hanya merangkum angka yang sudah ada dan menautkan ke halaman laporan
 * modul masing-masing.
 */
class LaporanController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Laporan/Index', [
            'role' => $user->role,
            'statistik' => match ($user->role) {
                'mahasiswa' => $this->statistikMahasiswa($user),
                'dosen' => $this->statistikDosen($user),
                'admin' => $this->statistikAdmin(),
                default => [],
            },
            'tautan' => $this->tautan($user->role),
        ]);
    }

    private function statistikMahasiswa($user): array
    {
        $mahasiswa = Mahasiswa::where('user_id', $user->id)->first();

        if (! $mahasiswa) {
            return [];
        }

        $hasilTerakhir = StudentStudyResult::where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('status', ['published', 'locked'])
            ->latest('id')
            ->first();

        $periodeAktif = PeriodeKrs::aktif()->first();

        $kehadiran = 0;
        $mkAktif = 0;
        if ($periodeAktif) {
            $kehadiran = (float) (Absensi::where('mahasiswa_id', $mahasiswa->id)
                ->where('periode_krs_id', $periodeAktif->id)
                ->selectRaw("COALESCE(ROUND(AVG(CASE WHEN status = 'hadir' THEN 100 ELSE 0 END), 1), 0) as rate")
                ->value('rate') ?? 0);

            $mkAktif = Krs::where('mahasiswa_id', $mahasiswa->id)
                ->where('periode_krs_id', $periodeAktif->id)
                ->whereIn('status', ['disetujui', 'diambil'])
                ->count();
        }

        return [
            ['label' => 'IPK', 'value' => (float) ($hasilTerakhir->cumulative_gpa ?? 0), 'suffix' => ''],
            ['label' => 'SKS Lulus', 'value' => (float) ($hasilTerakhir->earned_credits ?? 0), 'suffix' => ' SKS'],
            ['label' => 'MK Aktif', 'value' => $mkAktif, 'suffix' => ' MK'],
            ['label' => 'Kehadiran', 'value' => $kehadiran, 'suffix' => '%'],
        ];
    }

    private function statistikDosen($user): array
    {
        $dosen = $user->dosen;

        if (! $dosen) {
            return [];
        }

        return [
            ['label' => 'Kelas Mengajar', 'value' => $dosen->jadwalKuliahs()->count(), 'suffix' => ''],
            ['label' => 'Mahasiswa PA', 'value' => $dosen->advisees()->count(), 'suffix' => ''],
            ['label' => 'Bimbingan TA', 'value' => $dosen->thesisSupervisors()->count(), 'suffix' => ''],
        ];
    }

    private function statistikAdmin(): array
    {
        return [
            ['label' => 'Mahasiswa Aktif', 'value' => Mahasiswa::where('status', 'aktif')->count(), 'suffix' => ''],
            ['label' => 'Dosen', 'value' => Dosen::count(), 'suffix' => ''],
            ['label' => 'KRS Menunggu', 'value' => Krs::where('status', 'menunggu_persetujuan')->count(), 'suffix' => ''],
            ['label' => 'Calon Mahasiswa', 'value' => CalonMahasiswa::count(), 'suffix' => ''],
        ];
    }

    private function tautan(string $role): array
    {
        $tautan = [
            'mahasiswa' => [
                ['judul' => 'KHS & Transkrip', 'deskripsi' => 'Nilai per periode dan IPK kumulatif.', 'href' => route('mahasiswa.khs.index')],
                ['judul' => 'Kehadiran', 'deskripsi' => 'Rekap absensi seluruh mata kuliah.', 'href' => route('mahasiswa.absensi.index')],
                ['judul' => 'KRS', 'deskripsi' => 'Kartu rencana studi dan cetak KRS.', 'href' => route('mahasiswa.krs.index')],
                ['judul' => 'Surat Aktif', 'deskripsi' => 'Surat keterangan mahasiswa aktif.', 'href' => route('mahasiswa.surat-aktif.index')],
            ],
            'dosen' => [
                ['judul' => 'Jadwal & Absensi', 'deskripsi' => 'Kelas yang diampu dan rekap kehadiran.', 'href' => route('dosen.jadwal')],
                ['judul' => 'Tugas Akhir', 'deskripsi' => 'Bimbingan dan review sidang mahasiswa.', 'href' => route('dosen.tugas-akhir.index')],
                ['judul' => 'LPM', 'deskripsi' => 'Proposal penelitian dan pengabdian.', 'href' => route('dosen.lpm.proposals.index')],
                ['judul' => 'LMS', 'deskripsi' => 'Materi, tugas, dan forum pembelajaran.', 'href' => route('dosen.lms.index')],
            ],
            'admin' => [
                ['judul' => 'Laporan OBE', 'deskripsi' => 'Capaian CPL, matriks, dan analisis gap.', 'href' => route('admin.obe.report.index')],
                ['judul' => 'KHS Mahasiswa', 'deskripsi' => 'Buka KHS dan cetak transkrip per mahasiswa.', 'href' => route('admin.khs.student-list')],
                ['judul' => 'KRS', 'deskripsi' => 'Daftar KRS yang masuk dan status persetujuannya.', 'href' => route('admin.krs.index')],
                ['judul' => 'KRS Enrollment', 'deskripsi' => 'Registrasi kelas baru beserta approval.', 'href' => route('admin.krs-enrollment.index')],
                ['judul' => 'Hasil Studi', 'deskripsi' => 'Publikasi dan penguncian hasil studi.', 'href' => route('admin.study-results.index')],
                ['judul' => 'Data Mahasiswa', 'deskripsi' => 'Daftar, filter, dan export mahasiswa.', 'href' => route('admin.mahasiswa.index')],
                ['judul' => 'LPM', 'deskripsi' => 'Dashboard program, proposal, dan luaran.', 'href' => route('admin.lpm.dashboard')],
                ['judul' => 'Calon Mahasiswa', 'deskripsi' => 'Pendaftar PMB dan status verifikasinya.', 'href' => route('admin.calon-mahasiswa.index')],
            ],
        ];

        return $tautan[$role] ?? [];
    }
}
