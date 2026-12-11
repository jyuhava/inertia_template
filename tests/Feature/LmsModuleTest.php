<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\JadwalKuliah;
use App\Models\Krs;
use App\Models\LmsAssignment;
use App\Models\LmsChapter;
use App\Models\LmsCourse;
use App\Models\LmsMaterial;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\PeriodeKrs;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LmsModuleTest extends TestCase
{
    use RefreshDatabase;

    private array $base;

    protected function setUp(): void
    {
        parent::setUp();

        $this->base = $this->createBase();
    }

    private function createBase(): array
    {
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

        Krs::create([
            'mahasiswa_id' => $mahasiswa->id, 'jadwal_kuliah_id' => $jadwal->id,
            'periode_krs_id' => $periode->id, 'status' => 'disetujui',
        ]);

        $course = LmsCourse::create(['jadwal_kuliah_id' => $jadwal->id, 'description' => 'Kursus uji']);

        return compact('prodi', 'semester', 'periode', 'dosenUser', 'dosen', 'mhsUser', 'mahasiswa', 'mataKuliah', 'jadwal', 'course');
    }

    private function otherDosen(): User
    {
        $user = User::factory()->create(['role' => 'dosen']);
        Dosen::create([
            'user_id' => $user->id, 'nip' => '0001', 'nama_lengkap' => 'Dosen Lain',
            'jenis_kelamin' => 'L', 'tempat_lahir' => 'X', 'tanggal_lahir' => '1980-01-01',
            'alamat' => 'X', 'no_hp' => '0', 'pendidikan_terakhir' => 'S2',
            'bidang_keahlian' => 'X', 'jabatan_akademik' => 'Lektor', 'status' => 'aktif',
        ]);

        return $user;
    }

    private function chapterWithMaterial(): array
    {
        $chapter = LmsChapter::create(['lms_course_id' => $this->base['course']->id, 'title' => 'Bab 1', 'order' => 1]);
        $material = LmsMaterial::create(['lms_chapter_id' => $chapter->id, 'title' => 'Materi 1', 'type' => 'text', 'content' => 'x', 'order' => 1]);

        return [$chapter, $material];
    }

    public function test_dosen_dashboard_renders(): void
    {
        $this->actingAs($this->base['dosenUser'])->get(route('dosen.dashboard'))->assertOk();
    }

    public function test_mahasiswa_dashboard_renders(): void
    {
        $this->actingAs($this->base['mhsUser'])->get(route('mahasiswa.dashboard'))->assertOk();
    }

    public function test_lms_course_page_renders_with_chapter_for_all_roles(): void
    {
        LmsChapter::create(['lms_course_id' => $this->base['course']->id, 'title' => 'Bab 1', 'order' => 1]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($this->base['dosenUser'])->get(route('dosen.lms.show', $this->base['course']->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dosen/Lms/Show')
                ->has('course.jadwal_kuliah.dosen'));
        $this->actingAs($this->base['mhsUser'])->get(route('mahasiswa.lms.show', $this->base['course']->id))->assertOk();
        $this->actingAs($admin)->get(route('admin.lms-courses.show', $this->base['course']->id))->assertOk();
    }

    public function test_dosen_can_create_chapter_material_and_forum(): void
    {
        $this->actingAs($this->base['dosenUser'])
            ->post(route('dosen.lms.chapters.store', $this->base['course']->id), ['title' => 'Bab 1'])
            ->assertRedirect();

        $chapter = LmsChapter::firstOrFail();

        $this->actingAs($this->base['dosenUser'])
            ->post(route('dosen.lms.materials.store', $chapter->id), [
                'title' => 'Materi 1', 'type' => 'text', 'content' => '<p>Isi</p>',
            ])
            ->assertRedirect();

        $this->actingAs($this->base['dosenUser'])
            ->post(route('dosen.lms.forums.store', $chapter->id), ['title' => 'Forum 1', 'description' => 'Diskusi'])
            ->assertRedirect();

        $this->assertSame(1, LmsMaterial::count());
        $this->assertDatabaseHas('lms_forums', ['title' => 'Forum 1']);
    }

    public function test_dosen_cannot_manage_other_dosen_chapter_material_or_assignment(): void
    {
        [$chapter, $material] = $this->chapterWithMaterial();
        $assignment = LmsAssignment::create([
            'lms_chapter_id' => $chapter->id, 'title' => 'Tugas 1', 'description' => 'x',
            'komponen' => 'harian', 'bobot_komponen' => 1,
        ]);

        $other = $this->otherDosen();

        $this->actingAs($other)->delete(route('dosen.lms.chapters.delete', $chapter->id))->assertForbidden();
        $this->actingAs($other)->delete(route('dosen.lms.materials.delete', $material->id))->assertForbidden();
        $this->actingAs($other)->delete(route('dosen.lms.assignments.delete', $assignment->id))->assertForbidden();
        $this->actingAs($other)->get(route('dosen.lms.materials.edit', $material->id))->assertForbidden();

        $this->assertDatabaseHas('lms_chapters', ['id' => $chapter->id]);
        $this->assertDatabaseHas('lms_materials', ['id' => $material->id]);
        $this->assertDatabaseHas('lms_assignments', ['id' => $assignment->id]);
    }

    public function test_mahasiswa_cannot_toggle_progress_for_course_not_taken(): void
    {
        [, $material] = $this->chapterWithMaterial();

        $otherUser = User::factory()->create(['role' => 'mahasiswa']);
        Mahasiswa::create([
            'user_id' => $otherUser->id, 'nim' => '999999', 'nama_lengkap' => 'Orang Lain',
            'jenis_kelamin' => 'L', 'tempat_lahir' => 'X', 'tanggal_lahir' => '2005-01-01',
            'alamat' => 'X', 'no_hp' => '0', 'program_studi' => 'X', 'angkatan' => '2026',
            'status' => 'aktif', 'surat_komitmen' => 'dummy.pdf', 'komitmen_uploaded_at' => now(),
        ]);

        $this->actingAs($otherUser)
            ->post(route('mahasiswa.lms.materials.toggle', $material->id))
            ->assertForbidden();
    }

    public function test_mahasiswa_cannot_submit_assignment_for_course_not_taken(): void
    {
        $chapter = LmsChapter::create(['lms_course_id' => $this->base['course']->id, 'title' => 'Bab 1', 'order' => 1]);
        $assignment = LmsAssignment::create([
            'lms_chapter_id' => $chapter->id, 'title' => 'Tugas 1', 'description' => 'x',
            'komponen' => 'harian', 'bobot_komponen' => 1,
        ]);

        $otherUser = User::factory()->create(['role' => 'mahasiswa']);
        Mahasiswa::create([
            'user_id' => $otherUser->id, 'nim' => '999998', 'nama_lengkap' => 'Orang Lain 2',
            'jenis_kelamin' => 'L', 'tempat_lahir' => 'X', 'tanggal_lahir' => '2005-01-01',
            'alamat' => 'X', 'no_hp' => '0', 'program_studi' => 'X', 'angkatan' => '2026',
            'status' => 'aktif', 'surat_komitmen' => 'dummy.pdf', 'komitmen_uploaded_at' => now(),
        ]);

        $this->actingAs($otherUser)
            ->post(route('mahasiswa.lms.assignments.submit', $assignment->id), ['notes' => 'Jawaban'])
            ->assertForbidden();
    }

    public function test_video_material_url_is_saved_and_visible_to_student(): void
    {
        $chapter = LmsChapter::create(['lms_course_id' => $this->base['course']->id, 'title' => 'Bab 1', 'order' => 1]);

        $this->actingAs($this->base['dosenUser'])
            ->post(route('dosen.lms.materials.store', $chapter->id), [
                'title' => 'Video 1',
                'type' => 'video',
                'video_url' => 'https://example.com/video.mp4',
            ])
            ->assertRedirect();

        $material = LmsMaterial::firstOrFail();
        $this->assertSame('https://example.com/video.mp4', $material->video_url);

        $this->actingAs($this->base['mhsUser'])
            ->get(route('mahasiswa.lms.materials.show', $material->id))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Mahasiswa/Lms/MaterialShow')
                ->where('material.video_url', 'https://example.com/video.mp4'));
    }

    public function test_dosen_lms_index_includes_active_student_count(): void
    {
        $this->actingAs($this->base['dosenUser'])
            ->get(route('dosen.lms.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dosen/Lms/Index')
                ->where('schedules.0.jumlah_mahasiswa_aktual', 1));
    }

    public function test_dosen_without_profile_is_redirected_home_instead_of_looping(): void
    {
        $user = User::factory()->create(['role' => 'dosen']); // tanpa record Dosen

        $this->actingAs($user)
            ->get(route('dosen.dashboard'))
            ->assertRedirect('/');
    }

    public function test_rich_text_is_sanitized_before_display(): void
    {
        $chapter = LmsChapter::create(['lms_course_id' => $this->base['course']->id, 'title' => 'Bab 1', 'order' => 1]);

        LmsMaterial::create([
            'lms_chapter_id' => $chapter->id,
            'title' => 'Materi XSS',
            'type' => 'text',
            'content' => '<p>Halo</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">klik</a>',
            'order' => 1,
        ]);

        $material = LmsMaterial::firstOrFail();
        $this->assertStringContainsString('<p>Halo</p>', $material->content);
        $this->assertStringNotContainsString('<script', $material->content);
        $this->assertStringNotContainsString('onerror', $material->content);
        $this->assertStringNotContainsString('javascript:', $material->content);
    }
}
