<?php

namespace Tests\Feature\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\AuditLog;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Invitation;
use App\Models\Position;
use App\Models\User;
use App\Notifications\Organization\InvitationLink;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private const PASSWORD = 'a-long-enough-password';

    private CompanyMembership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function invite(string $email = 'new.person@example.com', array $changes = []): TestResponse
    {
        return $this->post(route('company.invitations.store', $this->admin->company), ['email' => $email, 'roles' => ['EMPLOYEE'], 'valid_days' => 7, ...$changes]);
    }

    private function invitation(): Invitation
    {
        return Invitation::query()->withoutGlobalScopes()->with(['roles' => fn ($roles) => $roles->withoutGlobalScopes()])->latest('id')->firstOrFail();
    }

    /** The links of all invitation emails so far, oldest first. Only the email contains the token. */
    private function links(): array
    {
        $links = [];
        Notification::assertSentOnDemand(InvitationLink::class, function (InvitationLink $notification) use (&$links) {
            $links[] = $notification->url;

            return true;
        });

        return $links;
    }

    private function leave(): void
    {
        $this->post(route('logout'));
        $this->app['auth']->forgetGuards();
        $this->flushSession();
    }

    /** @return array<string, string> */
    private function registration(): array
    {
        return ['name' => 'New Person', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
    }

    public function test_the_whole_path_from_invitation_to_a_working_employee(): void
    {
        $department = Department::factory()->for($this->admin->company)->create();
        $position = Position::factory()->for($this->admin->company)->create(['department_id' => $department->id]);
        $this->workIn($this->admin);
        $this->invite('New.Person@Example.com', ['roles' => ['EMPLOYEE', 'TRAINER'], 'employee_number' => 'K-9', 'display_name' => 'Rekan Baru', 'department' => $department->public_id, 'position' => $position->public_id])
            ->assertSessionHasNoErrors()->assertRedirect(route('company.invitations.index', $this->admin->company));
        $this->get(route('company.invitations.index', $this->admin->company))->assertSee('new.person@example.com');
        [$link] = $this->links();
        $this->leave();

        $this->get($link)->assertRedirect(route('invitation.show'))->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get(route('invitation.show'))->assertOk()->assertSee('PT Contoh A')->assertSee('new.person@example.com')->assertDontSee(basename($link));
        $this->post(route('invitation.register'), $this->registration())->assertSessionHasNoErrors()->assertRedirect(route('home'));

        $user = User::query()->where('email', 'new.person@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $membership = CompanyMembership::query()->withoutGlobalScopes()->where('user_id', $user->id)->sole();
        $this->assertSame([$this->admin->company_id, 'ACTIVE', 'K-9', 'Rekan Baru', $department->id, $position->id], [$membership->company_id, $membership->status->value, $membership->employee_number, $membership->display_name, $membership->department_id, $membership->position_id]);
        $this->assertDatabaseCount('company_membership_roles', 3);
        $this->get(route('company.home', $this->admin->company))->assertOk();
        $this->get(route('company.members.index', $this->admin->company))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::InvitationAccepted->value, 'company_id' => $this->admin->company_id, 'actor_id' => $user->id]);
    }

    public function test_only_a_hash_is_stored_and_the_token_reaches_no_page_or_audit_entry(): void
    {
        $this->workIn($this->admin);
        $this->invite();
        $token = basename($this->links()[0]);

        $this->assertSame(64, strlen($token));
        $this->assertSame(hash('sha256', $token), $this->invitation()->token_hash);
        $this->get(route('company.invitations.index', $this->admin->company))->assertDontSee($token)->assertDontSee($this->invitation()->token_hash);
        $recorded = AuditLog::query()->get()->map(fn (AuditLog $entry) => json_encode($entry->getAttributes()))->implode("\n");
        $this->assertStringNotContainsString($token, $recorded);
        $this->assertStringNotContainsString($this->invitation()->token_hash, $recorded);
        $this->assertArrayNotHasKey('token_hash', $this->invitation()->toArray());
    }

    public function test_a_link_works_once(): void
    {
        $this->workIn($this->admin);
        $this->invite();
        [$link] = $this->links();
        $this->leave();
        $this->get($link);
        $this->post(route('invitation.register'), $this->registration())->assertRedirect(route('home'));
        $this->leave();

        $this->get($link);
        $this->get(route('invitation.show'))->assertOk()->assertSee(__('invitations.accept.states.ACCEPTED.title'));
        $this->post(route('invitation.register'), ['name' => 'Second'] + $this->registration())->assertSessionHasErrors('invitation');
        $this->assertSame(1, User::query()->where('email', 'new.person@example.com')->count());
        $this->assertGuest();
    }

    public function test_opening_the_link_alone_uses_nothing(): void
    {
        $this->workIn($this->admin);
        $this->invite();
        [$link] = $this->links();
        $this->leave();

        $this->get($link);
        $this->get(route('invitation.show'));

        $this->assertNull($this->invitation()->accepted_at);
        $this->assertDatabaseMissing('users', ['email' => 'new.person@example.com']);
    }

    public function test_expired_revoked_and_unknown_links_are_refused(): void
    {
        $company = $this->admin->company;
        Invitation::factory()->for($company)->withRoles(CompanyRole::Employee)->withToken('expired-token')->expired()->create();
        Invitation::factory()->for($company)->withRoles(CompanyRole::Employee)->withToken('revoked-token')->revoked()->create();

        foreach (['expired-token' => 'EXPIRED', 'revoked-token' => 'REVOKED', 'unknown-token' => 'INVALID'] as $token => $state) {
            $this->get(route('invitations.open', $token))->assertRedirect(route('invitation.show'));
            $this->get(route('invitation.show'))->assertOk()->assertSee(__("invitations.accept.states.{$state}.title"));
            $this->post(route('invitation.register'), $this->registration())->assertSessionHasErrors('invitation');
        }
        $this->flushSession();
        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.states.INVALID.title'));
        $this->post(route('invitation.register'), $this->registration())->assertSessionHasErrors('invitation');
        $this->assertDatabaseMissing('users', ['name' => 'New Person']);
    }

    public function test_an_invitation_that_expires_while_the_page_is_open_is_refused(): void
    {
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::Employee)->withToken('a-token')->create();
        $this->get(route('invitations.open', 'a-token'));
        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.register'));

        $this->travel(8)->days();

        $this->post(route('invitation.register'), $this->registration())->assertSessionHasErrors('invitation');
    }

    public function test_resending_replaces_the_link_and_renews_the_date(): void
    {
        $this->workIn($this->admin);
        $this->invite(changes: ['valid_days' => 1]);
        $this->travel(3)->days();
        $this->actingAs($this->admin->user);
        $this->post(route('company.invitations.resend', [$this->admin->company, $this->invitation()]))->assertSessionHasNoErrors();
        [$old, $new] = $this->links();
        $this->assertSame(2, $this->invitation()->sent_count);
        $this->assertTrue($this->invitation()->expires_at->isFuture());
        $this->leave();

        $this->get($old);
        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.states.INVALID.title'));
        $this->get($new);
        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.register'));
    }

    public function test_a_revoked_invitation_cannot_be_resent_or_revoked_again(): void
    {
        $this->workIn($this->admin);
        $this->invite();
        $invitation = $this->invitation();
        $this->post(route('company.invitations.revoke', [$this->admin->company, $invitation]))->assertSessionHasNoErrors();

        $this->post(route('company.invitations.revoke', [$this->admin->company, $invitation]))->assertSessionHasErrors('invitation');
        $this->post(route('company.invitations.resend', [$this->admin->company, $invitation]))->assertSessionHasErrors('invitation');
        Notification::assertSentOnDemandTimes(InvitationLink::class, 1);
    }

    public function test_a_second_open_invitation_for_the_same_address_is_refused(): void
    {
        $this->workIn($this->admin);
        $this->invite();

        $this->invite('NEW.person@example.com')->assertSessionHasErrors('email');
        $this->assertSame(1, Invitation::query()->withoutGlobalScopes()->count());

        $first = $this->invitation();
        $first->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->invite()->assertSessionHasNoErrors();
        $this->post(route('company.invitations.resend', [$this->admin->company, $first]))->assertSessionHasErrors('invitation');
    }

    public function test_an_existing_account_must_sign_in_and_is_linked_without_being_changed(): void
    {
        $user = User::factory()->create(['email' => 'known@example.com', 'name' => 'Known Person']);
        $elsewhere = $this->member($this->company('PT Contoh B'), CompanyRole::Employee, $user);
        $password = $user->password;
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::Trainer)->withToken('a-token')->create(['email' => 'known@example.com', 'display_name' => 'Other Name']);

        $this->get(route('invitations.open', 'a-token'));
        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.sign_in'));
        $this->post(route('invitation.register'), $this->registration())->assertSessionHasErrors('invitation');
        $this->assertGuest();
        $this->post(route('invitation.accept'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => 'known@example.com', 'password' => 'password'])->assertRedirect(route('invitation.show'));
        $this->post(route('invitation.accept'))->assertSessionHasNoErrors()->assertRedirect(route('home'));

        $this->assertSame(['Known Person', $password], [$user->fresh()->name, $user->fresh()->password]);
        $this->assertSame(1, User::query()->where('email', 'known@example.com')->count());
        $this->assertDatabaseHas('company_memberships', ['user_id' => $user->id, 'company_id' => $this->admin->company_id, 'status' => 'ACTIVE', 'display_name' => 'Other Name']);
        $this->assertDatabaseHas('company_memberships', ['id' => $elsewhere->id, 'status' => 'ACTIVE', 'display_name' => null]);
    }

    public function test_another_person_who_is_signed_in_cannot_accept(): void
    {
        $other = User::factory()->create();
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::Employee)->withToken('a-token')->create();
        $this->actingAs($other);

        $this->get(route('invitations.open', 'a-token'));
        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.other_account.title'));
        $this->post(route('invitation.accept'))->assertSessionHasErrors('invitation');

        $this->assertDatabaseMissing('company_memberships', ['user_id' => $other->id]);
    }

    public function test_a_platform_account_can_never_join_a_company(): void
    {
        $superAdmin = $this->superAdmin();
        $this->workIn($this->admin);
        $this->invite($superAdmin->email)->assertSessionHasNoErrors();
        [$link] = $this->links();
        $this->leave();
        $this->actingAs($superAdmin)->get($link);

        $this->post(route('invitation.accept'))->assertSessionHasErrors('invitation');

        $this->assertDatabaseMissing('company_memberships', ['user_id' => $superAdmin->id]);
    }

    public function test_a_company_that_is_no_longer_active_cannot_be_joined(): void
    {
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::Employee)->withToken('a-token')->create();
        $this->get(route('invitations.open', 'a-token'));
        $this->admin->company->forceFill(['status' => 'SUSPENDED', 'suspended_at' => now()])->save();

        $this->get(route('invitation.show'))->assertSee(__('invitations.accept.states.INACTIVE.title'));
        $this->post(route('invitation.register'), $this->registration())->assertSessionHasErrors('invitation');
        $this->assertDatabaseMissing('users', ['name' => 'New Person']);
    }

    public function test_an_invitation_never_brings_a_suspended_member_back(): void
    {
        $member = $this->member($this->admin->company);
        $pending = Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::CompanyAdmin)->withToken('a-token')->create(['email' => $member->user->email]);
        $this->workIn($this->admin);
        $this->post(route('company.members.suspend', [$this->admin->company, $member]))->assertSessionHasNoErrors();
        $this->assertNotNull($pending->newQueryWithoutScopes()->find($pending->id)->revoked_at);

        $this->invite($member->user->email)->assertSessionHasErrors('email');

        $pending->forceFill(['revoked_at' => null, 'revoked_by' => null])->save();
        $this->leave();
        $this->actingAs($member->user)->get(route('invitations.open', 'a-token'));
        $this->post(route('invitation.accept'))->assertSessionHasErrors('invitation');
        $this->assertDatabaseHas('company_memberships', ['id' => $member->id, 'status' => 'SUSPENDED']);
    }

    public function test_an_ended_membership_starts_again_with_only_the_invited_roles(): void
    {
        $former = $this->member($this->admin->company, [CompanyRole::CompanyAdmin, CompanyRole::Trainer]);
        $former->forceFill(['status' => 'ENDED', 'ended_at' => now()->subYear()])->save();
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::Employee)->withToken('a-token')->create(['email' => $former->user->email]);
        $this->actingAs($former->user)->get(route('invitations.open', 'a-token'));

        $this->post(route('invitation.accept'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_memberships', ['id' => $former->id, 'status' => 'ACTIVE', 'ended_at' => null]);
        $this->assertSame(['EMPLOYEE'], $former->roles()->withoutGlobalScopes()->pluck('role')->map->value->all());
    }

    public function test_an_active_member_becomes_an_administrator_and_keeps_other_roles(): void
    {
        $trainer = $this->member($this->admin->company, CompanyRole::Trainer);
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::CompanyAdmin)->withToken('a-token')->create(['email' => $trainer->user->email]);
        $this->actingAs($trainer->user)->get(route('invitations.open', 'a-token'));

        $this->post(route('invitation.accept'))->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['COMPANY_ADMIN', 'TRAINER'], $trainer->roles()->withoutGlobalScopes()->pluck('role')->map->value->all());
    }

    public function test_a_company_admin_cannot_invite_an_administrator_or_touch_such_an_invitation(): void
    {
        $byPlatform = Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::CompanyAdmin)->create();
        $this->workIn($this->admin);

        foreach (['COMPANY_ADMIN', 'SUPER_ADMIN'] as $role) {
            $this->invite(changes: ['roles' => [$role]])->assertSessionHasErrors('roles.0');
        }
        $this->invite(changes: ['roles' => []])->assertSessionHasErrors('roles');
        $this->post(route('company.invitations.resend', [$this->admin->company, $byPlatform]))->assertForbidden();
        $this->post(route('company.invitations.revoke', [$this->admin->company, $byPlatform]))->assertForbidden();
        Notification::assertNothingSent();
    }

    public function test_the_company_in_the_address_decides_and_not_the_form(): void
    {
        $companyB = $this->company('PT Contoh B');
        $this->member($companyB, CompanyRole::CompanyAdmin, $this->admin->user);
        $foreign = Invitation::factory()->for($companyB)->withRoles(CompanyRole::Employee)->create();
        $this->workIn($this->admin);

        $this->invite(changes: ['company_id' => $companyB->id, 'company' => $companyB->public_id])->assertSessionHasNoErrors();
        $this->assertSame($this->admin->company_id, $this->invitation()->company_id);
        $this->invite('second@example.com', ['department' => Department::factory()->for($companyB)->create()->public_id])->assertSessionHasErrors('department');

        $this->get(route('company.invitations.index', $this->admin->company))->assertDontSee($foreign->email);
        $this->post(route('company.invitations.resend', [$this->admin->company, $foreign]))->assertNotFound();
        $this->post(route('company.invitations.revoke', [$this->admin->company, $foreign]))->assertNotFound();
        $this->post(route('company.invitations.store', $companyB), ['email' => 'x@example.com', 'roles' => ['EMPLOYEE'], 'valid_days' => 7])->assertStatus(409);
    }

    public function test_other_roles_cannot_invite(): void
    {
        $this->workIn($this->member($this->admin->company, [CompanyRole::Trainer, CompanyRole::Employee]));

        $this->get(route('company.invitations.index', $this->admin->company))->assertForbidden();
        $this->get(route('company.invitations.create', $this->admin->company))->assertForbidden();
        $this->invite()->assertForbidden();
        Notification::assertNothingSent();
    }

    public function test_sending_invitations_is_limited(): void
    {
        $this->workIn($this->admin);

        for ($i = 0; $i < 10; $i++) {
            $this->invite("person{$i}@example.com")->assertSessionHasNoErrors();
        }
        $this->invite('person10@example.com')->assertTooManyRequests();
    }

    public function test_a_weak_password_or_a_lookalike_address_is_refused(): void
    {
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::Employee)->withToken('a-token')->create();
        $this->get(route('invitations.open', 'a-token'));
        $this->post(route('invitation.register'), ['name' => 'X', 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->assertGuest();

        $this->workIn($this->admin)->invite('andré@example.com')->assertSessionHasErrors('email');
    }

    public function test_an_employee_number_taken_in_the_meantime_does_not_block_the_person(): void
    {
        $this->admin->forceFill(['employee_number' => 'K-1'])->save();
        Invitation::factory()->for($this->admin->company)->withRoles(CompanyRole::Employee)->withToken('a-token')->create(['employee_number' => 'K-1']);
        $this->get(route('invitations.open', 'a-token'));

        $this->post(route('invitation.register'), $this->registration())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_memberships', ['user_id' => auth()->id(), 'employee_number' => null]);
    }

    public function test_the_email_is_translated_and_goes_to_the_invited_address_only(): void
    {
        $this->workIn($this->admin);
        $this->invite();

        Notification::assertSentOnDemand(InvitationLink::class, function (InvitationLink $notification, array $channels, AnonymousNotifiable $to) {
            foreach (['id', 'en'] as $locale) {
                app()->setLocale($locale);
                $mail = $notification->toMail($to);
                $this->assertStringContainsString('PT Contoh A', $mail->subject);
                $this->assertDoesNotMatchRegularExpression('/mail\.invitation|[\s>]:[a-z]+\b/', strip_tags($mail->render()->toHtml()));
            }

            return $to->routes['mail'] === 'new.person@example.com' && $channels === ['mail'];
        });
    }
}
