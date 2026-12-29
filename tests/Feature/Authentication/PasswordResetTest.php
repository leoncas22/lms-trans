<?php

namespace Tests\Feature\Authentication;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Notifications\Account\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\FakeUncompromisedVerifier;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use BrowsesLikeAPerson, DatabaseTransactions;

    private const NEW_PASSWORD = 'correct horse battery';

    public function test_a_person_receives_a_link_and_sets_a_new_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        $url = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$url) {
            $url = $notification->url;

            return $notification instanceof ShouldBeEncrypted;
        });
        $this->get($url)->assertOk();
        $token = basename(parse_url($url, PHP_URL_PATH));

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::PasswordReset->value, 'subject_id' => $user->id]);
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'another long password', 'password_confirmation' => 'another long password',
        ])->assertSessionHasErrors('email');
    }

    public function test_the_answer_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $locked = User::factory()->locked()->create();

        $answers = [];
        foreach ([$user->email, $user->email, 'nobody@example.com', $locked->email] as $email) {
            $response = $this->from(route('password.request'))->post(route('password.email'), ['email' => $email])
                ->assertRedirect(route('password.request'))->assertSessionHasNoErrors();
            $answers[] = $response->getSession()->get('status');
        }

        $this->assertSame([__('passwords.sent')], array_values(array_unique($answers)));
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertNothingSentTo($locked);
    }

    public function test_a_wrong_token_and_an_unknown_address_give_the_same_error(): void
    {
        $user = User::factory()->create();

        foreach ([$user->email, 'nobody@example.com'] as $email) {
            $this->post(route('password.update'), [
                'token' => 'wrong', 'email' => $email,
                'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
            ])->assertSessionHasErrors(['email' => __('passwords.token')]);
        }
    }

    #[TestWith(['too short'])]
    #[TestWith([FakeUncompromisedVerifier::LEAKED])]
    #[TestWith(['this password is far too long for bcrypt, which silently ignores everything after 72'])]
    public function test_weak_passwords_are_refused(string $password): void
    {
        $user = User::factory()->create();

        $this->post(route('password.update'), [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_reset_ends_every_open_session(): void
    {
        $this->useRealSessions();
        $user = User::factory()->create();
        $this->signIn($user);
        $this->browse('GET', route('account.security'))->assertOk();
        $signedIn = $this->openAnotherBrowser();

        $this->browse('POST', route('password.update'), [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->returnToBrowser($signedIn);
        $this->browse('GET', route('account.security'))->assertRedirect(route('login'));
    }

    public function test_requests_for_links_are_limited(): void
    {
        foreach (range(1, 5) as $number) {
            $this->post(route('password.email'), ['email' => "person{$number}@example.com"])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'person6@example.com'])->assertTooManyRequests();
    }
}
