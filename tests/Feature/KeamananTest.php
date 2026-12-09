<?php

namespace Tests\Feature;

use Tests\TestCase;

class KeamananTest extends TestCase
{
    public function test_security_headers_are_sent(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeaderMissing('X-Powered-By')
            ->assertHeaderMissing('Strict-Transport-Security'); // http lokal: tanpa HSTS
    }

    public function test_camera_and_location_allowed_only_for_this_app(): void
    {
        $kebijakan = $this->get(route('login'))->headers->get('Permissions-Policy');

        $this->assertStringContainsString('camera=(self)', $kebijakan);
        $this->assertStringContainsString('geolocation=(self)', $kebijakan);
        $this->assertStringContainsString('microphone=()', $kebijakan);
    }

    public function test_https_adds_hsts(): void
    {
        $this->get('https://localhost/login')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_pages_block_right_click_and_view_source(): void
    {
        $this->get(route('login'))
            ->assertSee("addEventListener('contextmenu'", false)
            ->assertSee("k === 'U'", false);
    }

    public function test_csp_blocks_outside_scripts_frames_and_images(): void
    {
        $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        // iframe hanya dari YouTube (video adzan cadangan), tidak dari domain lain
        $this->assertMatchesRegularExpression('/frame-src https:\/\/www\.youtube\.com https:\/\/www\.youtube-nocookie\.com;/', $csp);
        $this->assertStringContainsString("img-src 'self' data: blob:", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString("'unsafe-eval'", str_replace("'wasm-unsafe-eval'", '', $csp));
    }

    public function test_pages_are_not_indexed_by_search_engines(): void
    {
        $this->get(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    public function test_gambling_promotion_and_links_are_rejected_in_forms(): void
    {
        foreach (['Slot gacor maxwin hari ini', 'daftar di situsku.xyz', 'info https://contoh.com', 'TOGEL online', 'hubungi wa.me/628123'] as $spam) {
            $this->post(route('login.process'), ['nama' => $spam, 'password' => 'rahasia'])
                ->assertSessionHasErrors(['nama' => 'Isian tidak boleh berisi link atau promosi (judi/iklan).']);
        }
    }

    public function test_normal_text_is_not_rejected_by_spam_filter(): void
    {
        $this->post(route('login.process'), ['nama' => 'Pak Toto Sudarto', 'password' => 'slot gacor']);

        $this->assertNotSame(
            'Isian tidak boleh berisi link atau promosi (judi/iklan).',
            session('errors')?->first('nama')
        );
    }
}
