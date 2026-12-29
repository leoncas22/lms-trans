<?php

namespace Tests\Feature\Authentication;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class TwoFactorChallengeTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions;

    private function passFirstStep(User $user): void
    {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_the_password_alone_is_not_enough_and_a_valid_code_completes_sign_in(): void
    {
        $user = $this->userWithTwoFactor();
        $this->passFirstStep($user);
        $this->get(route('account.security'))->assertRedirect(route('login'));
        $this->get(route('two-factor.login'))->assertOk();

        $this->post(route('two-factor.login.store'), ['code' => $this->codeFor($user)])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::LoginSucceeded->value, 'actor_id' => $user->id]);
    }

    public function test_a_wrong_code_is_refused_and_recorded_without_the_code(): void
    {
        $user = $this->userWithTwoFactor();
        $this->passFirstStep($user);

        $this->post(route('two-factor.login.store'), ['code' => 'abc123'])
            ->assertRedirect(route('two-factor.login'))->assertSessionHasErrors('code');

        $this->assertGuest();
        $entry = AuditLog::query()->where('event', AuditEvent::TwoFactorFailed)->sole();
        $this->assertStringNotContainsString('abc123', $entry->toJson());
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $this->codeFor($user);
        $this->passFirstStep($user);
        $this->post(route('two-factor.login.store'), ['code' => $code]);
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));

        $this->passFirstStep($user);
        $this->post(route('two-factor.login.store'), ['code' => $code])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once_and_never_appears_in_the_audit_log(): void
    {
        $user = $this->userWithTwoFactor();
        $recoveryCode = $user->recoveryCodes()[0];
        $this->passFirstStep($user);
        $this->get(route('two-factor.recovery'))->assertOk();
        $this->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));

        $this->passFirstStep($user);
        $this->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode])
            ->assertRedirect(route('two-factor.recovery'))->assertSessionHasErrors('recovery_code');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::RecoveryCodeUsed->value, 'actor_id' => $user->id]);
        foreach (AuditLog::query()->get() as $entry) {
            $this->assertStringNotContainsString($recoveryCode, $entry->toJson());
        }
    }

    public function test_codes_are_limited_to_five_a_minute_for_the_account(): void
    {
        $user = $this->userWithTwoFactor();
        $this->passFirstStep($user);
        foreach (range(1, 5) as $ignored) {
            $this->post(route('two-factor.login.store'), ['code' => '000000']);
        }

        $this->post(route('two-factor.login.store'), ['code' => $this->app->make('PragmaRX\Google2FA\Google2FA')->getCurrentOtp($this->secretOf($user))])
            ->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_the_session_identifier_changes_after_the_second_step(): void
    {
        $this->useRealSessions();
        $user = $this->userWithTwoFactor();
        $this->signIn($user)->assertRedirect(route('two-factor.login'));
        $between = $this->sessionCookie;

        $this->browse('POST', route('two-factor.login.store'), ['code' => $this->codeFor($user)])->assertRedirect();

        $this->assertNotSame($between, $this->sessionCookie);
        $this->assertDatabaseMissing('sessions', ['id' => $between]);
    }

    public function test_an_account_locked_between_the_two_steps_cannot_continue(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $this->codeFor($user);
        $this->passFirstStep($user);
        $user->forceFill(['status' => 'LOCKED'])->save();

        $this->post(route('two-factor.login.store'), ['code' => $code])->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
