<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pages_send_a_strict_content_policy_and_are_not_cached_after_sign_in(): void
    {
        $response = $this->get(route('login'))->assertHeader('X-Content-Type-Options', 'nosniff');
        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self' 'nonce-".Vite::cspNonce()."'", $policy);
        $this->assertStringNotContainsString('unsafe', $policy);
        $this->assertStringNotContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->actingAs(User::factory()->create())->get(route('companies.index'))
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_the_reset_page_does_not_leak_its_address(): void
    {
        $this->get(route('password.reset', ['token' => 'secret', 'email' => 'alex@example.com']))
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_error_pages_are_translated_and_keep_the_status(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee(__('errors.404.title'));
    }
}
