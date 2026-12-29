<?php

namespace Tests\Feature\Authentication;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Notifications\Account\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_an_unverified_person_is_sent_to_the_verification_page(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('companies.index'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertOk();
    }

    public function test_the_link_in_the_email_verifies_the_address(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('status');

        $url = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use (&$url) {
            $url = $notification->url;

            return true;
        });
        $this->get($url)->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::EmailVerified->value, 'actor_id' => $user->id]);
    }

    public function test_changed_expired_and_foreign_links_are_refused(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $link = fn (User $for, int $minutes = 60) => URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), ['id' => $for->id, 'hash' => sha1($for->email)]);
        $this->actingAs($user);

        $this->get($link($user).'x')->assertForbidden();
        $this->get($link($user, -1))->assertForbidden();
        $this->get($link($other))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }
}
