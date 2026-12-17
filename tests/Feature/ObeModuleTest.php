<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\DosenHomebaseHistory;
use App\Models\KelasKuliah;
use App\Models\KelasKuliahPengajar;
use App\Models\Kurikulum;
use App\Models\KurikulumMataKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ObeAssessment;
use App\Models\ObeAssessmentMapping;
use App\Models\ObeAssessmentScore;
use App\Models\ObeCpl;
use App\Models\ObeCplCourseMapping;
use App\Models\ObeCpmk;
use App\Models\ObeCpmkCplMapping;
use App\Models\ObeSubCpmk;
use App\Models\Prodi;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\ObeAchievementService;
use App\Services\ObeValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ObeModuleTest extends TestCase
{
    use RefreshDatabase;

    private function context(string $suffix = 'A'): array
    {
        $prodi = Prodi::create(['kode_prodi' => "TI-{$suffix}", 'nama_prodi' => "Teknik {$suffix}", 'jenjang' => 'S1', 'status' => 'aktif']);
        $tahunAjaran = TahunAjaran::create(['nama_tahun_ajaran' => "2026/2027 {$suffix}", 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-07-31', 'status' => 'aktif']);
        $semester = Semester::create(['tahun_ajaran_id' => $tahunAjaran->id, 'nama_semester' => 'Ganjil', 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2027-01-31', 'status' => 'aktif']);
        $kurikulum = Kurikulum::create(['kode' => "KUR-{$suffix}", 'nama' => "Kurikulum {$suffix}", 'prodi_id' => $prodi->id, 'semester_mulai_id' => $semester->id, 'status' => 'aktif']);
        $mataKuliah = MataKuliah::create(['kode_mata_kuliah' => "IF{$suffix}01", 'nama_mata_kuliah' => "Algoritma {$suffix}", 'sks' => 3, 'semester' => 1, 'prodi_id' => $prodi->id, 'jenis' => 'Wajib', 'status' => 'aktif']);
        KurikulumMataKuliah::create(['kurikulum_id' => $kurikulum->id, 'mata_kuliah_id' => $mataKuliah->id, 'semester' => 1, 'is_wajib' => true]);

        return compact('prodi', 'kurikulum', 'mataKuliah');
    }

    private function mahasiswa(Prodi $prodi): Mahasiswa
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        return Mahasiswa::create([
            'user_id' => $user->id, 'nim' => '2026'.str_pad((string) $prodi->id, 4, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Mahasiswa Uji', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Bandung', 'no_hp' => '081234567890', 'program_studi' => $prodi->nama_prodi, 'prodi_id' => $prodi->id, 'angkatan' => '2026', 'status' => 'aktif',
        ]);
    }

    public function test_duplicate_cpl_code_is_rejected_per_curriculum_scope(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        ObeCpl::create(['prodi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPL-01', 'name' => 'Sikap']);

        $this->actingAs($admin)->post(route('admin.obe.cpl.store'), [
            'prodi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPL-01', 'name' => 'Pengetahuan',
        ])->assertSessionHasErrors('code');
    }

    public function test_admin_can_create_cpl_and_duplicate_cpmk_code_is_rejected_in_its_scope(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.obe.cpl.store'), [
            'prodi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPL-01', 'name' => 'Sikap',
        ])->assertRedirect();
        $this->assertDatabaseHas('obe_audits', ['action' => 'created', 'auditable_type' => ObeCpl::class]);

        ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'Analisis']);
        $this->actingAs($admin)->post(route('admin.obe.cpmk.store'), [
            'mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'Implementasi',
        ])->assertSessionHasErrors('code');
    }

    public function test_cross_prodi_mappings_are_rejected(): void
    {
        $a = $this->context('A');
        $b = $this->context('B');
        $cpl = ObeCpl::create(['prodi_id' => $a['prodi']->id, 'kurikulum_id' => $a['kurikulum']->id, 'code' => 'CPL-01', 'name' => 'CPL A']);

        $this->expectException(ValidationException::class);
        app(ObeValidationService::class)->assertCplCourseMapping($cpl, $b['mataKuliah'], $a['kurikulum']);
    }

    public function test_cpmk_to_cpl_and_assessment_mapping_require_same_course_and_curriculum(): void
    {
        $a = $this->context('A');
        $b = $this->context('B');
        $cplA = ObeCpl::create(['prodi_id' => $a['prodi']->id, 'kurikulum_id' => $a['kurikulum']->id, 'code' => 'CPL-01', 'name' => 'CPL A']);
        $cplB = ObeCpl::create(['prodi_id' => $b['prodi']->id, 'kurikulum_id' => $b['kurikulum']->id, 'code' => 'CPL-01', 'name' => 'CPL B']);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $a['mataKuliah']->id, 'kurikulum_id' => $a['kurikulum']->id, 'code' => 'CPMK-01', 'title' => 'Mampu menguji']);
        $assessment = ObeAssessment::create(['mata_kuliah_id' => $a['mataKuliah']->id, 'type' => 'quiz', 'title' => 'Kuis 1', 'max_score' => 100, 'weight' => 20]);

        app(ObeValidationService::class)->assertCpmkCplMapping($cpmk, $cplA);
        app(ObeValidationService::class)->assertAssessmentMapping($assessment, $cpmk, null);
        $this->assertTrue(true);

        try {
            app(ObeValidationService::class)->assertCpmkCplMapping($cpmk, $cplB);
            $this->fail('Mapping lintas prodi harus ditolak.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_achievement_uses_weighted_assessment_evidence_and_cpl_threshold_gap(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $mahasiswa = $this->mahasiswa($prodi);
        $cpl = ObeCpl::create(['prodi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPL-01', 'name' => 'CPL']);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'CPMK']);
        ObeCpmkCplMapping::create(['cpmk_id' => $cpmk->id, 'cpl_id' => $cpl->id, 'weight' => 1]);
        $quiz = ObeAssessment::create(['mata_kuliah_id' => $mataKuliah->id, 'type' => 'quiz', 'title' => 'Quiz', 'max_score' => 100, 'weight' => 20]);
        $project = ObeAssessment::create(['mata_kuliah_id' => $mataKuliah->id, 'type' => 'project', 'title' => 'Proyek', 'max_score' => 100, 'weight' => 80]);
        ObeAssessmentMapping::create(['assessment_id' => $quiz->id, 'cpmk_id' => $cpmk->id, 'weight' => 1]);
        ObeAssessmentMapping::create(['assessment_id' => $project->id, 'cpmk_id' => $cpmk->id, 'weight' => 3]);
        ObeAssessmentScore::create(['assessment_id' => $quiz->id, 'mahasiswa_id' => $mahasiswa->id, 'score' => 80]);
        ObeAssessmentScore::create(['assessment_id' => $project->id, 'mahasiswa_id' => $mahasiswa->id, 'score' => 60]);

        $service = app(ObeAchievementService::class);
        $this->assertSame(65.0, $service->cpmkAchievement($cpmk, $mahasiswa)['achievement']);
        $report = $service->cplAchievement($cpl, $mahasiswa, 70);
        $this->assertSame(65.0, $report['achievement']);
        $this->assertSame(5.0, $report['gap']);
        $this->assertFalse($report['achieved']);
    }

    public function test_historical_curriculum_achievement_is_isolated(): void
    {
        $old = $this->context('OLD');
        $new = $this->context('NEW');
        $mahasiswa = $this->mahasiswa($old['prodi']);
        $oldCpl = ObeCpl::create(['prodi_id' => $old['prodi']->id, 'kurikulum_id' => $old['kurikulum']->id, 'code' => 'CPL-OLD', 'name' => 'CPL Lama']);
        ObeCpl::create(['prodi_id' => $new['prodi']->id, 'kurikulum_id' => $new['kurikulum']->id, 'code' => 'CPL-NEW', 'name' => 'CPL Baru']);

        $report = app(ObeAchievementService::class)->gapReport($old['kurikulum']->id, $mahasiswa);
        $this->assertCount(1, $report);
        $this->assertSame($oldCpl->id, $report[0]['cpl_id']);
    }

    public function test_legacy_penilaian_can_be_used_as_assessment_evidence(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $mahasiswa = $this->mahasiswa($prodi);
        $dosenUser = User::factory()->create(['role' => 'dosen']);
        $dosen = Dosen::create(['user_id' => $dosenUser->id, 'nip' => '19800002', 'nama_lengkap' => 'Dosen Penilaian', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1980-01-01', 'alamat' => 'Bandung', 'no_hp' => '081234567898', 'pendidikan_terakhir' => 'S2', 'bidang_keahlian' => 'Informatika']);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'CPMK']);
        $assessment = ObeAssessment::create(['mata_kuliah_id' => $mataKuliah->id, 'type' => 'uts', 'title' => 'UTS', 'max_score' => 100, 'weight' => 1]);
        ObeAssessmentMapping::create(['assessment_id' => $assessment->id, 'cpmk_id' => $cpmk->id, 'weight' => 1]);
        $penilaian = \App\Models\Penilaian::create([
            'mahasiswa_id' => $mahasiswa->id, 'jadwal_kuliah_id' => \App\Models\JadwalKuliah::create([
                'mata_kuliah_id' => $mataKuliah->id, 'dosen_id' => $dosen->id, 'semester_id' => $kurikulum->semester_mulai_id, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'ruangan' => 'R1', 'status' => 'aktif',
            ])->id,
            'periode_krs_id' => \App\Models\PeriodeKrs::create(['tahun_ajaran_id' => $kurikulum->semesterMulai->tahun_ajaran_id, 'semester_id' => $kurikulum->semester_mulai_id, 'nama_periode' => 'KRS Uji', 'tanggal_mulai' => '2026-08-01', 'tanggal_selesai' => '2026-08-10', 'status' => 'aktif'])->id,
            'nilai_akhir' => 75, 'status' => 'final',
        ]);
        ObeAssessmentScore::create(['assessment_id' => $assessment->id, 'mahasiswa_id' => $mahasiswa->id, 'penilaian_id' => $penilaian->id]);

        $this->assertSame(75.0, app(ObeAchievementService::class)->cpmkAchievement($cpmk, $mahasiswa)['achievement']);
    }

    public function test_lecturer_cannot_read_a_class_outside_their_homebase_scope(): void
    {
        $a = $this->context('A');
        $b = $this->context('B');
        $user = User::factory()->create(['role' => 'dosen']);
        $dosen = Dosen::create(['user_id' => $user->id, 'nip' => '19800001', 'nama_lengkap' => 'Dosen Uji', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1980-01-01', 'alamat' => 'Bandung', 'no_hp' => '081234567899', 'pendidikan_terakhir' => 'S2', 'bidang_keahlian' => 'Informatika']);
        DosenHomebaseHistory::create(['dosen_id' => $dosen->id, 'prodi_id' => $a['prodi']->id, 'tanggal_mulai' => '2020-01-01', 'status' => 'aktif']);
        $kelas = KelasKuliah::create(['mata_kuliah_id' => $b['mataKuliah']->id, 'kurikulum_id' => $b['kurikulum']->id, 'semester_id' => $b['kurikulum']->semester_mulai_id, 'kode_kelas' => 'A', 'kapasitas' => 30, 'status' => 'dibuka']);
        KelasKuliahPengajar::create(['kelas_kuliah_id' => $kelas->id, 'dosen_id' => $dosen->id, 'status' => 'aktif']);

        $this->expectException(ValidationException::class);
        app(ObeValidationService::class)->assertDosenCanReadClass($dosen, $kelas);
    }

    public function test_dosen_obe_index_lists_own_classes_and_selected_class_detail(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $user = User::factory()->create(['role' => 'dosen']);
        $dosen = Dosen::create(['user_id' => $user->id, 'nip' => '19800002', 'nama_lengkap' => 'Dosen OBE', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '1980-01-01', 'alamat' => 'Bandung', 'no_hp' => '081234567897', 'pendidikan_terakhir' => 'S2', 'bidang_keahlian' => 'Informatika']);
        DosenHomebaseHistory::create(['dosen_id' => $dosen->id, 'prodi_id' => $prodi->id, 'tanggal_mulai' => '2020-01-01', 'status' => 'aktif']);
        $kelas = KelasKuliah::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'semester_id' => $kurikulum->semester_mulai_id, 'kode_kelas' => 'OBE-A', 'kapasitas' => 30, 'status' => 'dibuka']);
        KelasKuliahPengajar::create(['kelas_kuliah_id' => $kelas->id, 'dosen_id' => $dosen->id, 'status' => 'aktif']);

        $this->actingAs($user)
            ->get(route('dosen.obe.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dosen/Obe/Index')
                ->has('kelasKuliah', 1)
                ->where('selectedClass', null)
            );

        $this->actingAs($user)
            ->get(route('dosen.obe.index', ['kelas_kuliah_id' => $kelas->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedClass.id', $kelas->id)
                ->where('filters.kelas_kuliah_id', (string) $kelas->id)
            );
    }

    public function test_cpmk_index_provides_course_and_curriculum_options_and_filters(): void
    {
        ['kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'Analisis']);

        $this->actingAs($admin)
            ->get(route('admin.obe.cpmk.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Obe/Cpmk/Index')
                ->has('mataKuliahs', 1)
                ->has('kurikulums', 1)
                ->has('cpmks.data', 1)
            );

        $this->actingAs($admin)
            ->get(route('admin.obe.cpmk.index', ['mata_kuliah_id' => $mataKuliah->id + 999]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('cpmks.data', 0));
    }

    public function test_admin_can_manage_cpmk_and_sub_cpmk(): void
    {
        ['kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.obe.cpmk.store'), [
            'mata_kuliah_id' => $mataKuliah->id,
            'kurikulum_id' => $kurikulum->id,
            'code' => 'CPMK-01',
            'title' => 'Mampu menganalisis',
        ])->assertRedirect();

        $cpmk = ObeCpmk::firstOrFail();

        $this->actingAs($admin)->post(route('admin.obe.sub-cpmk.store', $cpmk), [
            'code' => 'SUB-01',
            'title' => 'Menjelaskan konsep',
        ])->assertRedirect();

        $sub = ObeSubCpmk::firstOrFail();

        $this->actingAs($admin)->put(route('admin.obe.sub-cpmk.update', [$cpmk, $sub]), [
            'code' => 'SUB-01',
            'title' => 'Menjelaskan konsep (revisi)',
        ])->assertRedirect();
        $this->assertSame('Menjelaskan konsep (revisi)', $sub->fresh()->title);

        $this->actingAs($admin)->put(route('admin.obe.cpmk.update', $cpmk), [
            'mata_kuliah_id' => $mataKuliah->id,
            'kurikulum_id' => $kurikulum->id,
            'code' => 'CPMK-01',
            'title' => 'Mampu menganalisis (revisi)',
        ])->assertRedirect();
        $this->assertSame('Mampu menganalisis (revisi)', $cpmk->fresh()->title);

        $this->actingAs($admin)->delete(route('admin.obe.sub-cpmk.destroy', [$cpmk, $sub]))->assertRedirect();
        $this->assertSame('nonaktif', $sub->fresh()->status);

        $this->actingAs($admin)->delete(route('admin.obe.cpmk.destroy', $cpmk))->assertRedirect();
        $this->assertSame('nonaktif', $cpmk->fresh()->status);
    }

    public function test_sub_cpmk_milik_cpmk_lain_tidak_bisa_diubah(): void
    {
        ['kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $cpmkA = ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-A', 'title' => 'A']);
        $cpmkB = ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-B', 'title' => 'B']);
        $sub = ObeSubCpmk::create(['obe_cpmk_id' => $cpmkA->id, 'code' => 'SUB-01', 'title' => 'Sub A']);

        $this->actingAs($admin)
            ->put(route('admin.obe.sub-cpmk.update', [$cpmkB, $sub]), ['code' => 'SUB-X', 'title' => 'Hijack'])
            ->assertNotFound();

        $this->assertSame('Sub A', $sub->fresh()->title);
    }

    /**
     * Rantai lengkap OBE untuk satu CPL: matriks bobot, CPMK, assessment, dan
     * skor mahasiswa. Dipakai test halaman laporan supaya prop achievements dan
     * gaps benar-benar terisi.
     *
     * @return array{cpl: ObeCpl, cpmk: ObeCpmk, mahasiswa: Mahasiswa}
     */
    private function achievementGraph(Mahasiswa $mahasiswa, Kurikulum $kurikulum, MataKuliah $mataKuliah, int $score): array
    {
        $cpl = ObeCpl::create(['prodi_id' => $kurikulum->prodi_id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPL-01', 'name' => 'Sikap']);
        ObeCplCourseMapping::create(['cpl_id' => $cpl->id, 'mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'weight' => 100]);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'CPMK']);
        ObeCpmkCplMapping::create(['cpmk_id' => $cpmk->id, 'cpl_id' => $cpl->id, 'weight' => 100]);
        $assessment = ObeAssessment::create(['mata_kuliah_id' => $mataKuliah->id, 'type' => 'quiz', 'title' => 'Quiz', 'max_score' => 100, 'weight' => 100, 'status' => 'aktif']);
        ObeAssessmentMapping::create(['assessment_id' => $assessment->id, 'cpmk_id' => $cpmk->id, 'weight' => 1]);
        ObeAssessmentScore::create(['assessment_id' => $assessment->id, 'mahasiswa_id' => $mahasiswa->id, 'score' => $score]);

        return compact('cpl', 'cpmk', 'mahasiswa');
    }

    public function test_report_page_returns_matrix_achievement_and_gap_for_selected_mahasiswa(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->achievementGraph($this->mahasiswa($prodi), $kurikulum, $mataKuliah, 55);

        $mahasiswa = Mahasiswa::where('prodi_id', $prodi->id)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.obe.report.index', [
            'kurikulum_id' => $kurikulum->id,
            'mahasiswa_id' => $mahasiswa->id,
            'threshold' => 70,
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Obe/Report')
            ->has('cpls', 1)
            ->has('mataKuliahs', 1)
            ->has('matrix', 1)
            ->where('matrix.0.weight', 100)
            ->has('achievements', 1)
            ->where('achievements.0.cpl.kode', 'CPL-01')
            ->where('achievements.0.evidence_count', 1)
            ->where('achievements.0.achieved', false)
            ->has('gaps', 1)
            ->where('gaps.0.rekomendasi', 'Tinjau ulang penilaian assessment CPL ini; capaian masih 15.00% di bawah target 70.00%.')
        );
    }

    public function test_report_page_marks_cpl_above_threshold_as_achieved_and_without_gap(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->achievementGraph($this->mahasiswa($prodi), $kurikulum, $mataKuliah, 88);
        $mahasiswa = Mahasiswa::where('prodi_id', $prodi->id)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.obe.report.index', [
            'kurikulum_id' => $kurikulum->id,
            'mahasiswa_id' => $mahasiswa->id,
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Obe/Report')
            ->has('achievements', 1)
            ->where('achievements.0.achieved', true)
            ->has('gaps', 0)
        );
    }

    public function test_report_ignores_a_mahasiswa_belonging_to_another_prodi(): void
    {
        $a = $this->context('A');
        $b = $this->context('B');
        $admin = User::factory()->create(['role' => 'admin']);
        ObeCpl::create(['prodi_id' => $a['prodi']->id, 'kurikulum_id' => $a['kurikulum']->id, 'code' => 'CPL-01', 'name' => 'CPL A']);
        $mahasiswaB = $this->mahasiswa($b['prodi']);

        $this->actingAs($admin)->get(route('admin.obe.report.index', [
            'kurikulum_id' => $a['kurikulum']->id,
            'mahasiswa_id' => $mahasiswaB->id,
        ]))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Obe/Report')
            ->has('mahasiswas', 0)
            ->has('achievements', 0)
            ->has('gaps', 0)
        );
    }

    public function test_mapping_page_renders_and_admin_can_save_a_cpl_course_weight(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $cpl = ObeCpl::create(['prodi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPL-01', 'name' => 'Sikap']);

        $this->actingAs($admin)->get(route('admin.obe.mapping.index', ['kurikulum_id' => $kurikulum->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Obe/Mapping')
                ->has('cpls', 1)
                ->has('mataKuliahs', 1)
                // Mapping.jsx memfilter kolom matriks dengan field ini.
                ->where('mataKuliahs.0.kurikulum_id', $kurikulum->id)
                ->where('mataKuliahs.0.kode_mata_kuliah', $mataKuliah->kode_mata_kuliah)
            );

        $this->actingAs($admin)->post(route('admin.obe.mappings.cpl-course.store'), [
            'cpl_id' => $cpl->id, 'mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'weight' => 40,
        ])->assertRedirect();

        $this->assertDatabaseHas('obe_cpl_course_mappings', [
            'cpl_id' => $cpl->id, 'mata_kuliah_id' => $mataKuliah->id, 'weight' => 40,
        ]);
    }

    public function test_assessment_index_provides_options_and_admin_can_map_outcome(): void
    {
        ['kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $assessment = ObeAssessment::create(['mata_kuliah_id' => $mataKuliah->id, 'type' => 'tugas', 'title' => 'Tugas 1', 'max_score' => 100, 'weight' => 20]);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'Analisis']);

        $this->actingAs($admin)
            ->get(route('admin.obe.assessments.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Obe/Assessment/Index')
                ->has('mataKuliahs', 1)
                ->has('cpmks', 1)
                ->has('assessments.data', 1)
            );

        $this->actingAs($admin)->post(route('admin.obe.assessment-mappings.store'), [
            'assessment_id' => $assessment->id, 'cpmk_id' => $cpmk->id, 'weight' => 30,
        ])->assertRedirect();

        $mapping = ObeAssessmentMapping::where('assessment_id', $assessment->id)->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.obe.assessment-mappings.destroy', $mapping))
            ->assertRedirect();

        $this->assertNull(ObeAssessmentMapping::find($mapping->id));
    }

    public function test_admin_can_manage_cpmk_cpl_mapping(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum, 'mataKuliah' => $mataKuliah] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);
        $cpl = ObeCpl::create(['prodi_id' => $prodi->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPL-01', 'name' => 'Sikap']);
        $cpmk = ObeCpmk::create(['mata_kuliah_id' => $mataKuliah->id, 'kurikulum_id' => $kurikulum->id, 'code' => 'CPMK-01', 'title' => 'Analisis']);

        $this->actingAs($admin)->post(route('admin.obe.mappings.cpmk-cpl.store'), [
            'cpmk_id' => $cpmk->id, 'cpl_id' => $cpl->id, 'weight' => 60,
        ])->assertRedirect();

        $mapping = ObeCpmkCplMapping::firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.obe.mappings.cpmk-cpl.destroy', $mapping))
            ->assertRedirect();

        $this->assertNull(ObeCpmkCplMapping::find($mapping->id));
    }

    /**
     * Penjaga regresi untuk kelas bug "halaman Inertia ada tapi route-nya tidak
     * terdaftar": Sidebar dan Report.jsx dulu menunjuk ke URL yang tidak pernah
     * ada, sehingga menu berakhir 404 tanpa ada test yang gagal.
     */
    public function test_every_obe_admin_page_is_reachable(): void
    {
        ['prodi' => $prodi, 'kurikulum' => $kurikulum] = $this->context();
        $admin = User::factory()->create(['role' => 'admin']);

        $urls = [
            route('admin.obe.taxonomy-levels.index'),
            route('admin.obe.cpl.index'),
            route('admin.obe.cpmk.index'),
            route('admin.obe.mapping.index'),
            route('admin.obe.assessments.index'),
            route('admin.obe.report.index'),
            route('admin.obe.matrix', $kurikulum),
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_obe_pages_are_closed_to_non_admin_users(): void
    {
        $dosenUser = User::factory()->create(['role' => 'dosen']);
        $mahasiswaUser = User::factory()->create(['role' => 'mahasiswa']);

        foreach ([$dosenUser, $mahasiswaUser] as $user) {
            $this->actingAs($user)->get(route('admin.obe.report.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.obe.mapping.index'))->assertForbidden();
        }
    }
}
