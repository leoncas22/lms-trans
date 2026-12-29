<?php

namespace Tests\Feature\Account;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Livewire\Account\ActiveSessions;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\Account\AccountNotice;
use App\Notifications\Account\ConfirmNewEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\Concerns\FakeUncompromisedVerifier;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions;

    private const NEW_PASSWORD = 'another-long-password';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->user = User::factory()->create(['email' => 'old@example.com', 'name' => 'Old Name']);
    }

    private function linkSentTo(string $email): string
    {
        $link = null;
        Notification::assertSentOnDemand(ConfirmNewEmail::class, function (ConfirmNewEmail $notification, array $channels, object $to) use ($email, &$link) {
            $link = $notification->url;

            return $to->routes['mail'] === $email;
        });

        return $link;
    }

    public function test_a_person_changes_their_name_and_nothing_else(): void
    {
        $this->actingAs($this->user)->put(route('account.profile.update'), ['name' => 'New Name', 'email' => 'x@example.com', 'status' => 'LOCKED'])->assertSessionHasNoErrors();

        $this->assertSame(['New Name', 'old@example.com', true], [$this->user->fresh()->name, $this->user->fresh()->email, $this->user->fresh()->isActive()]);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::ProfileUpdated->value, 'subject_id' => $this->user->id]);
        $this->get(route('account.profile'))->assertOk()->assertSee('New Name');
    }

    public function test_a_new_address_counts_only_after_its_owner_confirms_it(): void
    {
        $this->actingAs($this->user)->post(route('account.email.store'), ['email' => 'New@Example.com', 'email_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame(['old@example.com', 'new@example.com'], [$this->user->fresh()->email, $this->user->fresh()->pending_email]);
        DB::table('password_reset_tokens')->insert(['email' => 'old@example.com', 'token' => 'x', 'created_at' => now()]);

        $this->get($this->linkSentTo('new@example.com'))->assertRedirect(route('account.profile'))->assertSessionHas('status');

        $fresh = $this->user->fresh();
        $this->assertSame(['new@example.com', null, true], [$fresh->email, $fresh->pending_email, $fresh->hasVerifiedEmail()]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old@example.com']);
        Notification::assertSentOnDemand(AccountNotice::class, fn (AccountNotice $notice, array $channels, object $to) => $to->routes['mail'] === 'old@example.com');
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::EmailChanged->value, 'subject_id' => $this->user->id]);
    }

    public function test_changing_the_address_needs_the_password(): void
    {
        $this->actingAs($this->user)->post(route('account.email.store'), ['email' => 'new@example.com', 'email_password' => 'wrong'])->assertSessionHasErrors('email_password');

        $this->assertNull($this->user->fresh()->pending_email);
        $this->assertArrayNotHasKey('email_password', session()->getOldInput());
        Notification::assertNothingSent();
    }

    public function test_an_address_in_use_is_not_revealed_and_never_taken_over(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->actingAs($this->user);

        $free = $this->post(route('account.email.store'), ['email' => 'free@example.com', 'email_password' => 'password'])->getSession()->get('status');
        $taken = $this->post(route('account.email.store'), ['email' => 'taken@example.com', 'email_password' => 'password'])->assertSessionHasNoErrors()->getSession()->get('status');

        $this->assertSame(str_replace('free@', 'taken@', $free), $taken);
        Notification::assertSentOnDemandTimes(ConfirmNewEmail::class, 1);
    }

    public function test_a_link_fails_when_the_address_was_taken_replaced_or_cancelled_in_the_meantime(): void
    {
        $this->actingAs($this->user)->post(route('account.email.store'), ['email' => 'new@example.com', 'email_password' => 'password']);
        $link = $this->linkSentTo('new@example.com');

        $other = User::factory()->create(['email' => 'new@example.com']);
        $this->get($link)->assertSessionHas('warning');
        $other->forceFill(['email' => 'else@example.com'])->save();

        $this->delete(route('account.email.destroy'))->assertSessionHasNoErrors();
        $this->get($link)->assertSessionHas('warning');
        $this->assertSame('old@example.com', $this->user->fresh()->email);
    }

    public function test_a_link_works_only_for_its_own_account_untampered_and_in_time(): void
    {
        $this->actingAs($this->user)->post(route('account.email.store'), ['email' => 'new@example.com', 'email_password' => 'password']);
        $link = $this->linkSentTo('new@example.com');

        $this->get($link.'x')->assertForbidden();
        $this->actingAs(User::factory()->create())->get($link)->assertSessionHas('warning');
        $this->travel(61)->minutes();
        $this->actingAs($this->user)->get($link)->assertForbidden();

        $this->assertSame('old@example.com', $this->user->fresh()->email);
    }

    public function test_changing_the_password_ends_other_sessions_and_keeps_this_one(): void
    {
        $this->useRealSessions();
        $this->signIn($this->user);
        $first = $this->openAnotherBrowser();
        $this->signIn($this->user);

        $this->browse('PUT', route('account.password.update'), ['current_password' => 'password', 'new_password' => self::NEW_PASSWORD, 'new_password_confirmation' => self::NEW_PASSWORD])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $this->user->fresh()->password));
        $this->browse('GET', route('account.profile'))->assertOk();
        $this->returnToBrowser($first);
        $this->browse('GET', route('account.profile'))->assertRedirect(route('login'));
        Notification::assertSentTo($this->user, AccountNotice::class);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::PasswordChanged->value, 'subject_id' => $this->user->id]);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, AuditLog::query()->get()->toJson());
    }

    public function test_a_password_change_is_refused_without_the_old_one_or_with_a_weak_new_one(): void
    {
        $this->actingAs($this->user);
        $change = fn (string $current, string $new, ?string $again = null) => $this->put(route('account.password.update'), ['current_password' => $current, 'new_password' => $new, 'new_password_confirmation' => $again ?? $new]);

        $change('wrong', self::NEW_PASSWORD)->assertSessionHasErrors('current_password');
        $change('password', 'short')->assertSessionHasErrors('new_password');
        $change('password', FakeUncompromisedVerifier::LEAKED)->assertSessionHasErrors('new_password');
        $change('password', self::NEW_PASSWORD, 'something-else-long')->assertSessionHasErrors('new_password');

        $this->assertSame([], array_intersect(['current_password', 'new_password', 'new_password_confirmation'], array_keys(session()->getOldInput())));
        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
    }

    public function test_an_administrator_without_a_second_factor_must_enrol_before_using_the_profile(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin, $this->user);

        $this->actingAs($admin->user)->get(route('account.profile'))->assertRedirect(route('account.security'));
    }

    public function test_one_other_session_can_be_ended_without_exposing_its_identifier(): void
    {
        $session = fn (string $id, int $userId) => DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'ip_address' => '192.0.2.1', 'user_agent' => 'Firefox', 'payload' => '', 'last_activity' => now()->unix()]);
        $session('session-of-mine-1', $this->user->id);
        $session('session-of-mine-2', $this->user->id);
        $session('session-of-another', User::factory()->create()->id);
        $this->actingAs($this->user)->confirmPassword();
        $reference = fn (string $id) => hash_hmac('sha256', $id, config('app.key'));

        Livewire::test(ActiveSessions::class)
            ->assertDontSeeHtml('session-of-mine-1')
            ->call('revoke', $reference('session-of-another'))
            ->call('revoke', $reference('session-of-mine-1'));

        $this->assertDatabaseMissing('sessions', ['id' => 'session-of-mine-1']);
        $this->assertDatabaseHas('sessions', ['id' => 'session-of-mine-2']);
        $this->assertDatabaseHas('sessions', ['id' => 'session-of-another']);
    }
}
