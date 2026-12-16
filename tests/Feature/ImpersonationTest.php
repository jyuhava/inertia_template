<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ImpersonateController;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    private function makeMahasiswa(User $user, string $nim = '2024001'): Mahasiswa
    {
        return Mahasiswa::create([
            'user_id' => $user->id,
            'nim' => $nim,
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
    }

    public function test_admin_can_impersonate_mahasiswa_see_banner_and_return(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = $this->makeMahasiswa($user);

        $this->actingAs($admin)
            ->post(route('admin.impersonate.store', ['type' => 'mahasiswa', 'id' => $mahasiswa->id]))
            ->assertRedirect(route('mahasiswa.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame($admin->id, session(ImpersonateController::SESSION_KEY)['id']);

        // Banner "kembali ke admin" harus terkirim di props Inertia pada
        // halaman milik mahasiswa (halaman surat komitmen selalu bisa dibuka).
        $this->get(route('mahasiswa.surat-komitmen.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.impersonating.admin_name', $admin->name)
                ->where('auth.impersonating.as_name', $user->name)
                ->where('auth.impersonating.as_role', 'mahasiswa')
            );

        $this->post(route('admin.impersonate.stop'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNull(session(ImpersonateController::SESSION_KEY));
    }

    public function test_unverified_impersonated_user_can_still_stop_impersonation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->unverified()->create(['role' => 'mahasiswa']);
        $mahasiswa = $this->makeMahasiswa($user);

        $this->actingAs($admin)
            ->post(route('admin.impersonate.store', ['type' => 'mahasiswa', 'id' => $mahasiswa->id]))
            ->assertRedirect(route('mahasiswa.dashboard'));

        // Middleware "verified" pada route stop akan membuat admin terjebak
        // di halaman verifikasi email milik akun target.
        $this->post(route('admin.impersonate.stop'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_cannot_impersonate_another_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $mahasiswa = $this->makeMahasiswa($otherAdmin);

        $this->actingAs($admin)
            ->from(route('admin.mahasiswa.index'))
            ->post(route('admin.impersonate.store', ['type' => 'mahasiswa', 'id' => $mahasiswa->id]))
            ->assertRedirect(route('admin.mahasiswa.index'))
            ->assertSessionHas('error');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_admin_cannot_start_impersonation(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);
        $mahasiswa = $this->makeMahasiswa($user, '2024002');

        $this->actingAs($user)
            ->post(route('admin.impersonate.store', ['type' => 'mahasiswa', 'id' => $mahasiswa->id]))
            ->assertForbidden();
    }
}
