<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dosen;
use App\Models\GradeScale;
use App\Models\JadwalKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Penilaian;
use App\Models\PeriodeKrs;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $prodi = Prodi::create(['kode_prodi' => 'TI', 'nama_prodi' => 'Teknik Informatika', 'jenjang' => 'S1', 'status' => 'aktif']);
        $ta = TahunAjaran::create(['nama_tahun_ajaran' => '2026/2027', 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-07-31', 'status' => 'aktif']);
        $semester = Semester::create(['tahun_ajaran_id' => $ta->id, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31', 'status' => 'aktif']);
        $period = PeriodeKrs::create(['nama_periode' => 'KRS Ganjil', 'tahun_ajaran_id' => $ta->id, 'semester_id' => $semester->id, 'tanggal_mulai' => now()->subDay(), 'tanggal_selesai' => now()->addDay(), 'status' => 'aktif']);
        $student = Mahasiswa::create(['user_id' => $user->id, 'nim' => '20260001', 'nama_lengkap' => 'Budi', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bogor', 'tanggal_lahir' => '2005-01-01', 'alamat' => 'Jl. A', 'no_hp' => '0800', 'prodi_id' => $prodi->id, 'program_studi' => $prodi->nama_prodi, 'angkatan' => '2026', 'status' => 'aktif', 'surat_komitmen' => 'test.pdf', 'komitmen_uploaded_at' => now()]);
        $course = MataKuliah::create(['kode_mata_kuliah' => 'IF101', 'nama_mata_kuliah' => 'Algoritma', 'sks' => 3, 'semester' => 1, 'prodi_id' => $prodi->id, 'jenis' => 'Wajib', 'status' => 'aktif']);
        $lecturerUser = User::factory()->create(['role' => 'dosen']);
        $lecturer = Dosen::create(['user_id' => $lecturerUser->id, 'nip' => '198001010001', 'nama_lengkap' => 'Dosen A', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bogor', 'tanggal_lahir' => '1980-01-01', 'alamat' => 'Jl. A', 'no_hp' => '0802', 'pendidikan_terakhir' => 'S2', 'bidang_keahlian' => 'Informatika']);
        $schedule = JadwalKuliah::create(['mata_kuliah_id' => $course->id, 'semester_id' => $semester->id, 'dosen_id' => $lecturer->id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'ruangan' => 'A', 'kapasitas' => 30, 'status' => 'aktif']);
        $krs = Krs::create(['mahasiswa_id' => $student->id, 'jadwal_kuliah_id' => $schedule->id, 'periode_krs_id' => $period->id, 'status' => 'disetujui']);
        GradeScale::create(['code' => 'A', 'name' => 'Sangat Baik', 'minimum_score' => 85, 'maximum_score' => 100, 'grade_point' => 4, 'is_passing' => true, 'is_active' => true]);
        Penilaian::create(['mahasiswa_id' => $student->id, 'jadwal_kuliah_id' => $schedule->id, 'periode_krs_id' => $period->id, 'nilai_akhir' => 90, 'nilai_huruf' => 'A', 'nilai_angka' => 4, 'status' => 'final']);
        Absensi::create(['jadwal_kuliah_id' => $schedule->id, 'mahasiswa_id' => $student->id, 'periode_krs_id' => $period->id, 'tanggal' => '2026-09-01', 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'status' => 'hadir', 'created_by' => $admin->id]);
        Absensi::create(['jadwal_kuliah_id' => $schedule->id, 'mahasiswa_id' => $student->id, 'periode_krs_id' => $period->id, 'tanggal' => '2026-09-08', 'jam_mulai' => '08:00', 'jam_selesai' => '09:40', 'status' => 'tidak_hadir', 'created_by' => $admin->id]);

        return compact('admin', 'user', 'student', 'period', 'krs', 'course', 'schedule');
    }

    public function test_public_can_verify_valid_khs_without_login(): void
    {
        extract($this->context());

        $url = route('verify.khs', [
            'doc' => 'KHS-'.$student->nim.'-'.$period->id,
            'nim' => $student->nim,
            'ips' => 4.0,
            'ipk' => 4.0,
            'status' => 'VALID',
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Dokumen Valid')
            ->assertSee('Kartu Hasil Studi (KHS)')
            ->assertSee('Budi')
            ->assertSee('20260001')
            ->assertSee('Ganjil')
            ->assertSee('4.00');
    }

    public function test_khs_verification_rejects_mismatched_or_incomplete_payload(): void
    {
        extract($this->context());

        $url = route('verify.khs', [
            'doc' => 'KHS-'.$student->nim.'-'.$period->id,
            'nim' => $student->nim,
            'ips' => 3.0,
            'ipk' => 4.0,
            'status' => 'VALID',
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid')
            ->assertDontSee('Budi');

        $this->get(route('verify.khs', ['doc' => 'KHS-'.$student->nim.'-'.$period->id]))
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid');
    }

    public function test_khs_verification_rejects_other_students_document_id(): void
    {
        extract($this->context());

        $url = route('verify.khs', [
            'doc' => 'KHS-19999999-'.$period->id,
            'nim' => $student->nim,
            'ips' => 4.0,
            'ipk' => 4.0,
            'status' => 'VALID',
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid')
            ->assertDontSee('Budi');
    }

    public function test_public_can_verify_krs_for_explicit_and_active_period(): void
    {
        extract($this->context());

        $explicit = route('verify.krs', [
            'doc' => 'KRS-'.$student->nim.'-'.$period->id,
            'nim' => $student->nim,
            'sks' => 3,
            'status' => 'APPROVED',
        ]);

        $this->get($explicit)
            ->assertOk()
            ->assertSee('Dokumen Valid')
            ->assertSee('Kartu Rencana Studi (KRS)')
            ->assertSee('Budi')
            ->assertSee('3 SKS')
            ->assertSee('Disetujui / Sah');

        $active = route('verify.krs', [
            'doc' => 'KRS-'.$student->nim.'-AKTIF',
            'nim' => $student->nim,
            'sks' => 3,
            'status' => 'APPROVED',
        ]);

        $this->get($active)
            ->assertOk()
            ->assertSee('Dokumen Valid')
            ->assertSee('Budi');

        $wrongSks = route('verify.krs', [
            'doc' => 'KRS-'.$student->nim.'-'.$period->id,
            'nim' => $student->nim,
            'sks' => 6,
            'status' => 'APPROVED',
        ]);

        $this->get($wrongSks)
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid')
            ->assertDontSee('Budi');
    }

    public function test_public_can_verify_attendance_summary(): void
    {
        extract($this->context());

        $valid = route('verify.absensi', [
            'doc' => 'ABS-'.$student->nim.'-'.$period->id,
            'nim' => $student->nim,
            'avg' => 50.0,
            'status' => 'VALID',
        ]);

        $this->get($valid)
            ->assertOk()
            ->assertSee('Dokumen Valid')
            ->assertSee('Rekap Kehadiran Mahasiswa')
            ->assertSee('Budi')
            ->assertSee('50.0%');

        $invalid = route('verify.absensi', [
            'doc' => 'ABS-'.$student->nim.'-'.$period->id,
            'nim' => $student->nim,
            'avg' => 100.0,
            'status' => 'VALID',
        ]);

        $this->get($invalid)
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid')
            ->assertDontSee('Budi');
    }

    public function test_public_can_verify_attendance_detail_with_and_without_period_param(): void
    {
        extract($this->context());

        // QR format lama (tanpa parameter periode) tetap harus valid.
        $legacy = route('verify.absensi-detail', [
            'doc' => 'ABS-DTL-'.$student->nim.'-'.$schedule->id,
            'nim' => $student->nim,
            'mk' => 'IF101',
            'pct' => 50.0,
            'status' => 'VALID',
        ]);

        $this->get($legacy)
            ->assertOk()
            ->assertSee('Dokumen Valid')
            ->assertSee('Detail Kehadiran Mata Kuliah')
            ->assertSee('Budi')
            ->assertSee('IF101 - Algoritma')
            ->assertSee('50.0% (1 dari 2 pertemuan)');

        // QR format baru membawa periode eksplisit.
        $withPeriod = route('verify.absensi-detail', [
            'doc' => 'ABS-DTL-'.$student->nim.'-'.$schedule->id,
            'nim' => $student->nim,
            'mk' => 'IF101',
            'pct' => 50.0,
            'periode' => $period->id,
            'status' => 'VALID',
        ]);

        $this->get($withPeriod)
            ->assertOk()
            ->assertSee('Dokumen Valid')
            ->assertSee('IF101 - Algoritma');

        $wrongCourse = route('verify.absensi-detail', [
            'doc' => 'ABS-DTL-'.$student->nim.'-'.$schedule->id,
            'nim' => $student->nim,
            'mk' => 'IF999',
            'pct' => 50.0,
            'periode' => $period->id,
            'status' => 'VALID',
        ]);

        $this->get($wrongCourse)
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid')
            ->assertDontSee('Budi');

        $wrongPercentage = route('verify.absensi-detail', [
            'doc' => 'ABS-DTL-'.$student->nim.'-'.$schedule->id,
            'nim' => $student->nim,
            'mk' => 'IF101',
            'pct' => 100.0,
            'periode' => $period->id,
            'status' => 'VALID',
        ]);

        $this->get($wrongPercentage)
            ->assertOk()
            ->assertSee('Dokumen Tidak Valid')
            ->assertDontSee('Budi');
    }
}
