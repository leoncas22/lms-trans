<?php

namespace Tests\Feature\Account;

use App\Actions\Account\RevokeSessions;
use App\Enums\AuditEvent;
use App\Livewire\Account\ActiveSessions;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class ActiveSessionsTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private function openSession(User $user, string $id, string $ip = '192.0.2.1'): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'ip_address' => $ip, 'user_agent' => 'Firefox', 'payload' => '', 'last_activity' => now()->unix()]);
    }

    public function test_a_person_sees_only_their_own_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $this->openSession($user, 'mine');
        $this->openSession(User::factory()->create(), 'foreign', '198.51.100.7');
        $this->actingAs($user)->confirmPassword();

        Livewire::test(ActiveSessions::class)->assertSee('192.0.2.1')->assertDontSee('198.51.100.7');
    }

    public function test_the_other_sessions_end_and_those_of_other_people_stay(): void
    {
        $user = User::factory()->create();
        $this->openSession($user, 'current');
        $this->openSession($user, 'other');
        $this->openSession(User::factory()->create(), 'foreign');

        app(RevokeSessions::class)->handle($user, except: 'current');

        $this->assertSame(['current', 'foreign'], DB::table('sessions')->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::SessionsRevoked->value, 'subject_id' => $user->id]);
    }

    public function test_ending_sessions_needs_a_recent_password_confirmation(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $this->openSession($user, 'other');
        $this->actingAs($user);

        Livewire::test(ActiveSessions::class)->call('revokeOthers')->assertRedirect(route('password.confirm'));

        $this->assertDatabaseHas('sessions', ['id' => 'other']);
    }
}
