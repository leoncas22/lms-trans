<?php

namespace Tests\Feature\Authentication;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class SignInTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions;

    public function test_a_person_signs_in_and_the_event_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::LoginSucceeded->value, 'actor_id' => $user->id]);
    }

    public function test_wrong_password_unknown_address_and_locked_account_give_the_same_answer(): void
    {
        $user = User::factory()->create();
        $locked = User::factory()->locked()->create();

        foreach ([[$user->email, 'wrong'], ['nobody@example.com', 'password'], [$locked->email, 'password']] as [$email, $password]) {
            $this->from(route('login'))->post(route('login.store'), ['email' => $email, 'password' => $password])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
            $this->assertGuest();
        }

        $this->assertSame(3, AuditLog::query()->where('event', AuditEvent::LoginFailed)->count());
    }

    public function test_a_failed_sign_in_never_stores_the_password_or_the_typed_address(): void
    {
        $this->post(route('login.store'), ['email' => 'typed-by-mistake@example.com', 'password' => 'my-secret-password']);

        $entry = AuditLog::query()->where('event', AuditEvent::LoginFailed)->sole();

        $this->assertStringNotContainsString('my-secret-password', $entry->toJson());
        $this->assertStringNotContainsString('typed-by-mistake', $entry->toJson());
    }

    public function test_the_session_identifier_changes_at_sign_in_and_the_old_one_stops_working(): void
    {
        $this->useRealSessions();
        $user = User::factory()->create();
        $this->browse('GET', route('login'))->assertOk();
        $before = $this->sessionCookie;

        $this->signIn($user)->assertRedirect(route('home'));

        $this->assertNotSame($before, $this->sessionCookie);
        $this->assertDatabaseMissing('sessions', ['id' => $before]);
        $this->browse('GET', route('account.security'))->assertOk();
    }

    public function test_signing_out_destroys_the_session(): void
    {
        $this->useRealSessions();
        $user = User::factory()->create();
        $this->signIn($user);
        $signedIn = $this->sessionCookie;

        $this->browse('POST', route('logout'))->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['id' => $signedIn]);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::LoggedOut->value, 'actor_id' => $user->id]);
        $this->returnToBrowser($signedIn);
        $this->browse('GET', route('account.security'))->assertRedirect(route('login'));
    }

    public function test_the_sixth_failed_attempt_is_refused_even_with_the_right_password(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $ignored) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::LoginThrottled->value]);
    }

    public function test_one_address_cannot_try_many_accounts(): void
    {
        foreach (range(1, 30) as $number) {
            $this->post(route('login.store'), ['email' => "person{$number}@example.com", 'password' => 'wrong']);
        }

        $this->postJson(route('login.store'), ['email' => 'person31@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_locking_an_account_ends_a_session_that_is_already_open(): void
    {
        $this->useRealSessions();
        $user = User::factory()->create();
        $this->signIn($user);
        $this->browse('GET', route('account.security'))->assertOk();

        $user->forceFill(['status' => 'LOCKED'])->save();

        $this->browse('GET', route('account.security'))->assertRedirect(route('login'));
    }

    public function test_a_super_admin_is_signed_out_after_thirty_idle_minutes_and_others_are_not(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->get(route('platform.home'))->assertOk();
        $this->travel(29)->minutes();
        $this->get(route('platform.home'))->assertOk();
        $this->travel(31)->minutes();
        $this->get(route('platform.home'))->assertRedirect(route('session.expired'));
        $this->assertGuest();

        $employee = $this->member($this->company(), CompanyRole::Employee);
        $this->workIn($employee);
        $this->travel(31)->minutes();
        $this->get(route('company.home', $employee->company))->assertOk();
    }

    #[TestWith(['register'])]
    #[TestWith(['passkeys/login/options'])]
    #[TestWith(['user/passkeys/options'])]
    #[TestWith(['user/two-factor-recovery-codes'])]
    #[TestWith(['user/two-factor-secret-key'])]
    public function test_registration_passkeys_and_secret_endpoints_do_not_exist(string $path): void
    {
        $this->actingAs(User::factory()->create())->get($path)->assertNotFound();
        $this->assertContains($this->post($path)->status(), [404, 405]);
        $this->assertFalse(Route::has('register'));
    }

    public function test_no_account_is_seeded(): void
    {
        $before = DB::table('users')->count();

        $this->seed();

        $this->assertSame($before, DB::table('users')->count());
    }
}
