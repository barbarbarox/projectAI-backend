<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserAiConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiOnboardingAndResponsiveUiTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUser(string $tier = 'gratis', string $password = 'Password123!'): User
    {
        static $seq = 500;
        $seq++;

        return User::create([
            'name'         => $tier === 'admin' ? 'Admin Uji' : 'Pengguna Uji',
            'nama_lengkap' => $tier === 'admin' ? 'Admin Uji' : 'Pengguna Uji',
            'email'        => $tier . '_ui_' . $seq . '@redsim.test',
            'password'     => bcrypt($password),
            'tier'         => $tier,
            'is_verified'  => true,
            'phone'        => '62812345' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
        ]);
    }

    public function test_login_flashes_just_authenticated_and_dashboard_shows_priority_ai_onboarding_when_unconfigured(): void
    {
        config([
            'services.recaptcha.site_key'   => null,
            'services.recaptcha.secret_key' => null,
        ]);
        \Illuminate\Support\Facades\Http::fake();

        $user = $this->makeUser('gratis', 'Rahasia123!');

        $loginResp = $this->post('/masuk', [
            'email'    => $user->email,
            'password' => 'Rahasia123!',
        ]);

        $loginResp->assertRedirect('/dashboard');
        $loginResp->assertSessionHas('just_authenticated', true);

        $dashResp = $this->get(route('dashboard'));

        $dashResp->assertOk()
            ->assertSee('id="rs-ai-required-modal"', false)
            ->assertSee('z-index: 1200;', false)
            ->assertSee('window.RS_HAS_AI_CONFIG = false;', false)
            ->assertSee('window.RS_JUST_AUTHENTICATED = true;', false)
            ->assertSee("mode: 'onboarding'", false)
            ->assertSee('Atur Model AI Sekarang')
            ->assertSee(route('profile.ai'), false);
    }

    public function test_dashboard_does_not_auto_trigger_onboarding_when_user_already_configured_ai(): void
    {
        $user = $this->makeUser('gratis');

        UserAiConfig::create([
            'user_id'        => $user->id,
            'provider'       => 'gemini',
            'auth_type'      => 'api_key',
            'api_key'        => 'AIzaSyTestConfiguredKey1234567890',
            'selected_model' => 'gemini-2.5-flash',
            'is_active'      => true,
        ]);

        $resp = $this->actingAs($user)
            ->withSession(['just_authenticated' => true])
            ->get(route('dashboard'));

        $resp->assertOk()
            ->assertSee('window.RS_HAS_AI_CONFIG = true;', false)
            ->assertDontSee("window.rsShowAiConfigModal('', '', { mode: 'onboarding' });", false);
    }

    public function test_ai_integrated_pages_render_responsive_markup_and_ai_guard_hooks(): void
    {
        $user = $this->makeUser('gratis');

        $this->actingAs($user)
            ->get(route('analisis.url'))
            ->assertOk()
            ->assertSee('rs-url-choice-grid', false)
            ->assertSee('rs-url-action-row', false)
            ->assertSee("rsRequireAiConfig('Pemindaian URL berbasis AI')", false);

        $this->actingAs($user)
            ->get(route('analisis.kode'))
            ->assertOk()
            ->assertSee("rsRequireAiConfig('Analisis Kode berbasis AI')", false);

        $this->actingAs($user)
            ->get(route('analisis.cve-intel'))
            ->assertOk()
            ->assertSee("rsRequireAiConfig('CVE Intelligence (AI + RAG Triage)')", false);

        $this->actingAs($user)
            ->get(route('threat-hunt.index'))
            ->assertOk()
            ->assertSee("rsRequireAiConfig('Threat Hunt (AI + RAG)')", false);

        $this->actingAs($user)
            ->get(route('chat-ai'))
            ->assertOk()
            ->assertSee("rsRequireAiConfig('Chat AI / Tanya AI')", false)
            ->assertSee("rsShowAiConfigModal('Chat AI / Tanya AI')", false);
    }

    public function test_admin_generate_soal_ai_returns_422_ai_not_configured_without_active_ai(): void
    {
        $admin = $this->makeUser('admin');

        $resp = $this->actingAs($admin)->postJson(route('admin.tantangan.generate-ai'), [
            'tingkat_kesulitan' => 'mudah',
            'format_soal'       => 'quiz',
            'use_rag'           => 'tidak',
        ]);

        $resp->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code'    => 'AI_NOT_CONFIGURED',
            ]);
    }
}
