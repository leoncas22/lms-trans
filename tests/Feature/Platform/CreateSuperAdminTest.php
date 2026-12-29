<?php

namespace Tests\Feature\Platform;

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesIdentities;
use Tests\Concerns\FakeUncompromisedVerifier;
use Tests\TestCase;

class CreateSuperAdminTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private const PASSWORD = 'correct horse battery';

    public function test_the_command_creates_a_super_admin(): void
    {
        $this->artisan('platform:create-super-admin')
            ->expectsQuestion(__('platform.create_admin.name'), 'Alex Morgan')
            ->expectsQuestion(__('platform.create_admin.email'), 'Alex@Example.com')
            ->expectsQuestion(__('platform.create_admin.password'), self::PASSWORD)
            ->expectsQuestion(__('platform.create_admin.password_confirmation'), self::PASSWORD)
            ->doesntExpectOutputToContain(self::PASSWORD)
            ->assertSuccessful();

        $user = User::query()->firstWhere('email', 'alex@example.com');
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::PlatformRoleGranted->value, 'subject_id' => $user->id]);
        $this->actingAs($user)->get(route('platform.home'))->assertRedirect(route('account.security'));
    }

    public function test_a_weak_password_or_an_existing_address_is_refused(): void
    {
        $member = $this->member($this->company())->user;

        foreach ([['alex@example.com', FakeUncompromisedVerifier::LEAKED], [$member->email, self::PASSWORD]] as [$email, $password]) {
            $this->artisan('platform:create-super-admin')
                ->expectsQuestion(__('platform.create_admin.name'), 'Alex Morgan')
                ->expectsQuestion(__('platform.create_admin.email'), $email)
                ->expectsQuestion(__('platform.create_admin.password'), $password)
                ->expectsQuestion(__('platform.create_admin.password_confirmation'), $password)
                ->assertFailed();
        }

        $this->assertDatabaseMissing('users', ['email' => 'alex@example.com']);
        $this->assertFalse($member->fresh()->isSuperAdmin());
    }
}
