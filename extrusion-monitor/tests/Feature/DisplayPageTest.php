<?php

namespace Tests\Feature;

use App\Models\DisplaySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisplayPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_token_shows_the_page(): void
    {
        $settings = DisplaySetting::singleton();
        $token = $settings->generatePublicToken();

        $response = $this->get("/display/{$token}");

        $response->assertStatus(200);
        $response->assertSee('ExtruVision');
    }

    public function test_invalid_token_returns_403(): void
    {
        DisplaySetting::singleton()->generatePublicToken();

        $response = $this->get('/display/not-a-real-token');

        $response->assertStatus(403);
    }

    public function test_is_public_false_returns_403(): void
    {
        $settings = DisplaySetting::singleton();
        $token = $settings->generatePublicToken();
        $settings->update(['is_public' => false]);

        $response = $this->get("/display/{$token}");

        $response->assertStatus(403);
    }
}
