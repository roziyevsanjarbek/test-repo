<?php

namespace Tests\Feature;

use App\Support\PrivacyPolicy;
use Tests\TestCase;

/**
 * The privacy policy page the app opens in its WebView, at the URL the
 * privacy-policy API hands out.
 */
class PrivacyPolicyPageTest extends TestCase
{
    public function test_the_policy_page_renders_with_the_operator_details_and_the_end_signal(): void
    {
        config([
            'privacy.company' => 'Izisol MChJ',
            'privacy.email' => 'info@izisol.uz',
            'privacy.retention_days' => 60,
        ]);

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('Maxfiylik siyosati')
            ->assertSee('Izisol MChJ')
            ->assertSee('info@izisol.uz')
            ->assertSee('60 kun ichida')
            ->assertSee('privacy-policy:end')
            ->assertSee(PrivacyPolicy::CURRENT_VERSION);
    }

    public function test_unset_details_stay_visible_as_placeholders(): void
    {
        config(['privacy.tin' => '[STIR]']);

        $this->get('/privacy-policy')->assertOk()->assertSee('[STIR]');
    }

    public function test_the_api_hands_out_this_page(): void
    {
        $this->assertSame(route('privacy-policy'), PrivacyPolicy::url());
    }
}
