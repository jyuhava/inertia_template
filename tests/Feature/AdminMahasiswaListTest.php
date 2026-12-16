<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\PddiktiMahasiswaMapping;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminMahasiswaListTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function makeMahasiswa(array $overrides = []): Mahasiswa
    {
        $this->sequence++;
        $n = $this->sequence;

        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'name' => $overrides['nama_lengkap'] ?? "Mahasiswa {$n}",
        ]);

        return Mahasiswa::create(array_merge([
            'user_id' => $user->id,
            'nim' => "2024{$n}",
            'nama_lengkap' => "Mahasiswa {$n}",
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Jl. Test',
            'no_hp' => '08123456789',
            'program_studi' => 'Teknik Informatika',
            'angkatan' => '2024',
            'status' => 'aktif',
        ], $overrides));
    }

    public function test_page_two_reports_correct_filtered_count(): void
    {
        $admin = $this->admin();
        foreach (range(1, 15) as $ignored) {
            $this->makeMahasiswa();
        }

        $this->actingAs($admin)
            ->get(route('admin.mahasiswa.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Mahasiswa/Index')
                ->where('filteredCount', 15)
                ->where('mahasiswas.total', 15)
                ->where('mahasiswas.current_page', 2)
                ->has('mahasiswas.data', 5)
            );
    }

    public function test_pddikti_filter_is_scoped_by_search_and_includes_unmapped_rows(): void
    {
        $admin = $this->admin();

        $alpha = $this->makeMahasiswa(['nim' => 'AAA001', 'nama_lengkap' => 'Alpha']);
        PddiktiMahasiswaMapping::create(['mahasiswa_id' => $alpha->id, 'status_mapping' => 'mapped']);

        // Beta tidak punya mapping sama sekali.
        $this->makeMahasiswa(['nim' => 'BBB002', 'nama_lengkap' => 'Beta']);

        $gamma = $this->makeMahasiswa(['nim' => 'AAA003', 'nama_lengkap' => 'Alfa Gamma']);
        PddiktiMahasiswaMapping::create(['mahasiswa_id' => $gamma->id, 'status_mapping' => 'unmapped']);

        $this->actingAs($admin)
            ->get(route('admin.mahasiswa.index', ['search' => 'AAA', 'status_pddikti' => 'unmapped']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filteredCount', 1)
                ->has('mahasiswas.data', 1)
                ->where('mahasiswas.data.0.nim', 'AAA003')
            );
    }

    public function test_unmapped_filter_returns_rows_without_mapping_and_with_unmapped_status(): void
    {
        $admin = $this->admin();

        $this->makeMahasiswa(); // tanpa mapping

        $unmapped = $this->makeMahasiswa();
        PddiktiMahasiswaMapping::create(['mahasiswa_id' => $unmapped->id, 'status_mapping' => 'unmapped']);

        $mapped = $this->makeMahasiswa();
        PddiktiMahasiswaMapping::create(['mahasiswa_id' => $mapped->id, 'status_mapping' => 'mapped']);

        $this->actingAs($admin)
            ->get(route('admin.mahasiswa.index', ['status_pddikti' => 'unmapped']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('filteredCount', 2));
    }
}
