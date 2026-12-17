<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LaporanPageTest extends TestCase
{
    use RefreshDatabase;

    private function mahasiswaUser(): User
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => '2024001',
            'nama_lengkap' => $user->name,
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Bogor',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Jl. Test',
            'no_hp' => '08123456789',
            'program_studi' => 'Teknik Informatika',
            'angkatan' => '2024',
            'status' => 'aktif',
        ]);

        return $user;
    }

    public function test_mahasiswa_laporan_page_shows_summary_and_links(): void
    {
        $this->actingAs($this->mahasiswaUser())
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Laporan/Index')
                ->where('role', 'mahasiswa')
                ->has('statistik', 4)
                ->has('tautan', 4)
                ->where('tautan.0.href', route('mahasiswa.khs.index'))
            );
    }

    public function test_admin_laporan_page_shows_report_hub(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('role', 'admin')
                ->has('statistik', 4)
                ->has('tautan', 8)
            );
    }

    public function test_dosen_without_profile_still_gets_laporan_page(): void
    {
        $dosen = User::factory()->create(['role' => 'dosen']);

        $this->actingAs($dosen)
            ->get(route('laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('role', 'dosen')
                ->has('statistik', 0)
                ->has('tautan', 4)
            );
    }

    public function test_guest_cannot_open_laporan(): void
    {
        $this->get(route('laporan.index'))->assertRedirect(route('login'));
    }
}
