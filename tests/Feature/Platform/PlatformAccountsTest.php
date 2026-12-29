<?php

namespace Tests\Feature\Platform;

use App\Enums\AuditEvent;
use App\Enums\UserStatus;
use App\Livewire\Platform\AccountStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\Concerns\PostsLivewireUpdates;
use Tests\TestCase;

class PlatformAccountsTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions, PostsLivewireUpdates;

    public function test_a_super_admin_locks_and_unlocks_an_account(): void
    {
        $this->useRealSessions();
        $user = User::factory()->create();
        $this->signIn($user);
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
        $admin = $this->superAdmin();
        $this->actingAs($admin);

        $component = Livewire::test(AccountStatus::class)->set('email', $user->email)->call('find')->assertSee($user->name)
            ->call('review')->set('type', 'SECURITY')->set('reason', 'Reported as stolen.')->set('acknowledged', true)->call('proceed')->call('lock')->assertHasNoErrors();
        $this->assertSame(UserStatus::Locked, $user->fresh()->status);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::AccountLocked->value, 'actor_id' => $admin->id, 'subject_id' => $user->id]);

        $component->call('unlock');
        $this->assertSame(UserStatus::Active, $user->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::AccountUnlocked->value, 'subject_id' => $user->id]);
    }

    public function test_super_admins_cannot_lock_themselves(): void
    {
        $admin = $this->superAdmin();
        $this->superAdmin();
        $this->actingAs($admin);

        Livewire::test(AccountStatus::class)->set('email', $admin->email)->call('find')->call('lock')->assertForbidden();

        $this->assertTrue($admin->fresh()->isActive());
    }

    public function test_other_people_cannot_use_the_component(): void
    {
        $this->actingAs($this->member($this->company())->user);

        Livewire::test(AccountStatus::class)->assertForbidden();
    }

    public function test_an_open_page_stops_working_when_the_platform_role_is_revoked(): void
    {
        $admin = $this->superAdmin();
        $snapshot = $this->snapshotOf($this->actingAs($admin)->get(route('platform.accounts')), 'platform.account-status');
        $admin->platformRoleAssignments()->update(['revoked_at' => now()]);

        $this->callLivewire($snapshot, 'find')->assertNotFound();
    }
}
