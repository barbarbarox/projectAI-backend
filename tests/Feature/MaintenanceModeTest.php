<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\MaintenanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(string $tier = 'gratis'): User
    {
        static $seq = 1;
        $seq++;

        return User::create([
            'name'        => $tier === 'admin' ? 'Admin RedSim' : 'Pengguna Biasa',
            'nama_lengkap'=> $tier === 'admin' ? 'Admin RedSim' : 'Pengguna Biasa',
            'email'       => $tier . '_' . $seq . '_' . uniqid() . '@redsim.test',
            'password'    => bcrypt('Password123!'),
            'tier'        => $tier,
            'is_verified' => true,
            'phone'       => '62812345' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
        ]);
    }

    public function test_when_maintenance_disabled_all_public_and_user_routes_are_accessible(): void
    {
        $user = $this->makeUser('gratis');

        $this->get('/')->assertOk();
        $this->get('/masuk')->assertOk();
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_when_maintenance_enabled_guests_are_blocked_on_landing_and_public_pages(): void
    {
        app(MaintenanceService::class)->enable(
            'Pembaruan Sistem RedSim',
            'Kami sedang memperbaiki modul pemindaian.',
            '± 20 menit',
            'Admin RedSim'
        );

        $this->get('/')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '300')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('Pembaruan Sistem RedSim')
            ->assertSee('Kami sedang memperbaiki modul pemindaian.')
            ->assertSee('± 20 menit')
            ->assertSee('Akses Administrator');

        $this->get('/panduan')->assertStatus(503);
        $this->get('/masuk')->assertStatus(503);
        $this->get('/daftar')->assertStatus(503);
        $this->get('/edukasi/leaderboard')->assertStatus(503);
    }

    public function test_when_maintenance_enabled_regular_logged_in_users_are_blocked_everywhere_except_logout(): void
    {
        $regularUser = $this->makeUser('gratis');

        app(MaintenanceService::class)->enable(
            'Pemeliharaan Terjadwal',
            'Layanan ditutup sementara.',
            '16.00 WIB',
            'Admin RedSim'
        );

        $this->actingAs($regularUser)
            ->get('/')
            ->assertStatus(503)
            ->assertSee('Pemeliharaan Terjadwal')
            ->assertSee('Keluar akun');

        $this->actingAs($regularUser)->get('/dashboard')->assertStatus(503);
        $this->actingAs($regularUser)->get('/analisis/url')->assertStatus(503);
        $this->actingAs($regularUser)->get('/analisis/kode')->assertStatus(503);
        $this->actingAs($regularUser)->get('/laporan')->assertStatus(503);
        $this->actingAs($regularUser)->get('/temuan')->assertStatus(503);

        // JSON/API requests receive structured 503 JSON
        $this->actingAs($regularUser)
            ->getJson('/api/ai-health')
            ->assertStatus(503)
            ->assertJson([
                'maintenance' => true,
                'title'       => 'Pemeliharaan Terjadwal',
            ]);

        // Logout tetap diizinkan untuk pengguna biasa
        $this->actingAs($regularUser)
            ->post('/keluar')
            ->assertRedirect('/');
    }

    public function test_when_maintenance_enabled_admin_has_full_unrestricted_access_and_can_preview(): void
    {
        $admin = $this->makeUser('admin');

        app(MaintenanceService::class)->enable(
            'Perbaikan Besar',
            'Sedang peningkatan infrastruktur.',
            '1 jam',
            $admin->name
        );

        // Admin bebas mengakses landing page, fitur user, dan halaman admin
        $this->actingAs($admin)->get('/')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Mode pemeliharaan sedang aktif');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Mode pemeliharaan sedang aktif');
        $this->actingAs($admin)->get('/admin/kesehatan-sistem')->assertOk()->assertSee('Mode Pemeliharaan Sistem');
        $this->actingAs($admin)->get('/admin/pemeliharaan/pratinjau')
            ->assertOk()
            ->assertSee('Mode Pratinjau Admin')
            ->assertSee('Perbaikan Besar');
    }

    public function test_admin_can_toggle_maintenance_mode_and_actions_are_logged(): void
    {
        $admin = $this->makeUser('admin');
        $regularUser = $this->makeUser('gratis');

        // Non-admin ditolak (503 saat aktif / 403 saat nonaktif)
        $this->actingAs($regularUser)
            ->post(route('admin.pemeliharaan.update'), ['action' => 'enable'])
            ->assertForbidden();

        // Admin mengaktifkan mode pemeliharaan
        $this->actingAs($admin)
            ->post(route('admin.pemeliharaan.update'), [
                'action'   => 'enable',
                'title'    => 'Peningkatan Keamanan',
                'message'  => 'Sedang memperbarui sistem inti.',
                'estimate' => '30 menit',
            ])
            ->assertRedirect();

        $this->assertTrue(app(MaintenanceService::class)->isEnabled());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action'  => 'maintenance_enabled',
        ]);

        // Pastikan tamu langsung diblokir 503
        $this->app['auth']->logout();
        $this->get('/')->assertStatus(503)->assertSee('Peningkatan Keamanan');

        // Admin menonaktifkan kembali
        $this->actingAs($admin)
            ->post(route('admin.pemeliharaan.update'), ['action' => 'disable'])
            ->assertRedirect();

        $this->assertFalse(app(MaintenanceService::class)->isEnabled());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action'  => 'maintenance_disabled',
        ]);

        // Tamu dan user biasa kembali dapat mengakses web secara normal
        $this->app['auth']->logout();
        $this->get('/')->assertOk();
        $this->actingAs($regularUser)->get('/dashboard')->assertOk();
    }

    public function test_google_oauth_entry_bypasses_maintenance_for_admin_anti_lockout(): void
    {
        app(MaintenanceService::class)->enable('Pemeliharaan', 'Sedang perbaikan', '', 'Admin');

        // Route /oauth/google tidak boleh diblokir 503 oleh middleware maintenance
        $response = $this->get('/oauth/google');
        $this->assertNotEquals(503, $response->getStatusCode());
    }

    public function test_artisan_command_can_toggle_maintenance_mode(): void
    {
        $this->artisan('redsim:maintenance', ['action' => 'on', '--title' => 'CLI Maintenance'])
            ->assertSuccessful();
        $this->assertTrue(app(MaintenanceService::class)->isEnabled());

        $this->artisan('redsim:maintenance', ['action' => 'status'])
            ->assertSuccessful();

        $this->artisan('redsim:maintenance', ['action' => 'off'])
            ->assertSuccessful();
        $this->assertFalse(app(MaintenanceService::class)->isEnabled());
    }
}
