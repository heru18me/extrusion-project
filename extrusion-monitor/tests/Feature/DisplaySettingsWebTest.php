<?php

namespace Tests\Feature;

use App\Models\DisplaySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplaySettingsWebTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'            => 'Heru Gunawan',
            'operator_number' => '4088',
            'password'        => bcrypt('ext123'),
            'role'            => 'admin',
            'position'        => 'Engineer',
            'department'      => 'Engineering',
            'is_active'       => true,
        ]);
    }

    public function test_admin_can_view_display_settings_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/settings/display');

        $response->assertStatus(200);
        $response->assertSee('Display configuration');
        $response->assertSee('Grid columns');
        $response->assertSee('Public access');
    }

    public function test_admin_can_update_columns_and_interval(): void
    {
        $response = $this->actingAs($this->admin)->post('/settings/display', [
            'columns'          => 4,
            'interval_seconds' => 15,
            'auto_slide'       => '1',
            'is_public'        => '0',
            'ticker_speed'     => 60,
        ]);

        $response->assertRedirect(route('settings.display'));
        $response->assertSessionHas('success', 'Settings updated');

        $settings = DisplaySetting::singleton()->fresh();
        $this->assertSame(4, $settings->columns);
        $this->assertSame(15, $settings->interval_seconds);
        $this->assertTrue($settings->auto_slide);
    }

    public function test_admin_can_enable_public_access_and_get_a_url(): void
    {
        $response = $this->actingAs($this->admin)->post('/settings/display', [
            'columns'          => 2,
            'interval_seconds' => 10,
            'auto_slide'       => '1',
            'is_public'        => '1',
            'regenerate_token' => '1',
            'ticker_speed'     => 60,
        ]);

        $response->assertRedirect(route('settings.display'));

        $settings = DisplaySetting::singleton()->fresh();
        $this->assertTrue($settings->is_public);
        $this->assertNotNull($settings->public_token);

        $page = $this->actingAs($this->admin)->get('/settings/display');
        $page->assertSee(url('/display/' . $settings->public_token));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/settings/display');

        $response->assertRedirect('/login');
    }
}
