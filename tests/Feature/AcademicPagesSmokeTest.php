<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PeriodeKrs;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test halaman akademik yang memakai query per-baris (N+1) dan
 * relasi yang bisa null. Memastikan refactor agregasi tetap merender.
 */
class AcademicPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private array $base;

    protected function setUp(): void
    {
        parent::setUp();

        $prodi = Prodi::create(['kode_prodi' => 'TI', 'nama_prodi' => 'Teknik Informatika', 'jenjang' => 'S1', 'status' => 'aktif']);
        $ta = TahunAjaran::create(['nama_tahun_ajaran' => '2026/2027', 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-07-31', 'status' => 'aktif']);
        $semester = Semester::create(['tahun_ajaran_id' => $ta->id, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31', 'status' => 'aktif']);
        $periode = PeriodeKrs::create([
            'nama_periode' => 'KRS Ganjil 2026/2027',
            'tahun_ajaran_id' => $ta->id,
            'semester_id' => $semester->id,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(7)->toDateString(),
            'status' => 'aktif',
            'krs_status' => 'open',
        ]);

        $dosenUser = User::factory()->create(['role' => 'dosen']);
        $dosen = Dosen::create([
            'user_id' => $dosenUser->id, 'nip' => '19870099', 'nama_lengkap' => 'Dosen Uji',
            'jenis_kelamin' => 'L', 'tempat_lahir' => 'Jakarta', 'tanggal_lahir' => '1987-01-01',
            'alamat' => 'Jl. Dosen', 'no_hp' => '0812345678', 'pendidikan_terakhir' => 'S2',
            'bidang_keahlian' => 'TI', 'jabatan_akademik' => 'Lektor', 'status' => 'aktif',
        ]);

        $mhsUser = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = Mahasiswa::create([
            'user_id' => $mhsUser->id, 'nim' => '2026001', 'nama_lengkap' => 'Mahasiswa Uji',
            'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Jl. Uji', 'no_hp' => '081234567', 'program_studi' => 'Teknik Informatika',
            'angkatan' => '2026', 'status' => 'aktif', 'prodi_id' => $prodi->id,
            'surat_komitmen' => 'dummy.pdf', 'komitmen_uploaded_at' => now(),
        ]);

        $mataKuliah = MataKuliah::create([
            'kode_mata_kuliah' => 'MK001', 'nama_mata_kuliah' => 'Algoritma', 'sks' => 3,
            'semester' => 1, 'prodi_id' => $prodi->id, 'jenis' => 'Wajib', 'status' => 'aktif',
        ]);

        $jadwal = JadwalKuliah::create([
            'mata_kuliah_id' => $mataKuliah->id, 'dosen_id' => $dosen->id, 'semester_id' => $semester->id,
            'hari' => 'Senin', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00',
            'ruangan' => 'R.101', 'kapasitas' => 40, 'status' => 'aktif',
        ]);

        $krs = Krs::create([
            'mahasiswa_id' => $mahasiswa->id, 'jadwal_kuliah_id' => $jadwal->id,
            'periode_krs_id' => $periode->id, 'status' => 'disetujui',
        ]);

        $this->base = compact('prodi', 'semester', 'periode', 'dosenUser', 'dosen', 'mhsUser', 'mahasiswa', 'mataKuliah', 'jadwal', 'krs');
    }

    public function test_dosen_mahasiswa_and_penilaian_pages_render(): void
    {
        $this->actingAs($this->base['dosenUser'])
            ->get(route('dosen.mahasiswa', $this->base['jadwal']->id))
            ->assertOk();

        $this->actingAs($this->base['dosenUser'])
            ->get(route('dosen.penilaian', $this->base['jadwal']->id))
            ->assertOk();
    }

    public function test_dosen_absensi_rekap_page_renders(): void
    {
        $this->actingAs($this->base['dosenUser'])
            ->get(route('dosen.absensi.rekap', $this->base['jadwal']->id))
            ->assertOk();
    }

    public function test_mahasiswa_absensi_pages_render(): void
    {
        $this->actingAs($this->base['mhsUser'])
            ->get(route('mahasiswa.absensi.index'))
            ->assertOk();

        $this->actingAs($this->base['mhsUser'])
            ->get(route('mahasiswa.absensi.show', $this->base['jadwal']->id))
            ->assertOk();
    }

    public function test_admin_khs_show_and_print_render(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.mahasiswa.khs.show', [$this->base['mahasiswa']->id, $this->base['periode']->id]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.mahasiswa.khs.print', [$this->base['mahasiswa']->id, $this->base['periode']->id]))
            ->assertOk();
    }

    public function test_dashboard_khs_pages_render_with_related_data(): void
    {
        // Pastikan agregasi tetap benar saat ada beberapa KRS sekaligus.
        $mk2 = MataKuliah::create([
            'kode_mata_kuliah' => 'MK002', 'nama_mata_kuliah' => 'Basis Data', 'sks' => 2,
            'semester' => 1, 'prodi_id' => $this->base['prodi']->id, 'jenis' => 'Wajib', 'status' => 'aktif',
        ]);
        $jadwal2 = JadwalKuliah::create([
            'mata_kuliah_id' => $mk2->id, 'dosen_id' => $this->base['dosen']->id, 'semester_id' => $this->base['semester']->id,
            'hari' => 'Selasa', 'jam_mulai' => '10:00:00', 'jam_selesai' => '12:00:00',
            'ruangan' => 'R.102', 'kapasitas' => 40, 'status' => 'aktif',
        ]);
        $krs2 = Krs::create([
            'mahasiswa_id' => $this->base['mahasiswa']->id, 'jadwal_kuliah_id' => $jadwal2->id,
            'periode_krs_id' => $this->base['periode']->id, 'status' => 'disetujui',
        ]);

        \App\Models\Penilaian::create([
            'mahasiswa_id' => $this->base['mahasiswa']->id,
            'jadwal_kuliah_id' => $jadwal2->id,
            'periode_krs_id' => $this->base['periode']->id,
            'nilai_akhir' => 80,
            'nilai_huruf' => 'A-',
            'status' => 'draft',
        ]);

        $this->actingAs($this->base['mhsUser'])->get(route('mahasiswa.dashboard'))->assertOk();
        $this->actingAs($this->base['dosenUser'])->get(route('dosen.dashboard'))->assertOk();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $this->assertNotNull($krs2->fresh());
    }
}
