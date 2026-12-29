<?php

namespace Tests\Feature\Platform;

use App\Actions\Platform\DecideBreakGlass;
use App\Enums\AuditEvent;
use App\Enums\BreakGlassArea;
use App\Enums\BreakGlassCategory;
use App\Enums\BreakGlassState;
use App\Enums\CompanyRole;
use App\Models\AuditLog;
use App\Models\BreakGlassGrant;
use App\Models\Company;
use App\Models\User;
use App\Notifications\Platform\BreakGlassNotice;
use App\Support\Tenancy\CompanyContext;
use App\Support\Tenancy\ReadOnlyCompanyContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class BreakGlassTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function requestData(User $requester, Company $company, array $changes = []): array
    {
        return [
            'company' => $company->public_id,
            'category' => BreakGlassCategory::Support->value,
            'reason' => 'The company asked for help with its member list.',
            'areas' => [BreakGlassArea::People->value],
            'duration' => 60,
            'password' => 'password',
            'code' => $this->codeFor($requester),
            ...$changes,
        ];
    }

    private function activeGrant(User $requester, Company $company, array $state = []): BreakGlassGrant
    {
        return BreakGlassGrant::factory()->active()->create(['requested_by' => $requester, 'company_id' => $company, ...$state]);
    }

    public function test_a_request_is_approved_by_the_company_started_and_ended(): void
    {
        Notification::fake();
        $superAdmin = $this->superAdmin();
        $companyAdmin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $employee = $this->member($companyAdmin->company);

        $this->actingAs($superAdmin)->post(route('platform.break-glass.store'), $this->requestData($superAdmin, $companyAdmin->company))
            ->assertSessionHasNoErrors()->assertRedirect();
        $grant = BreakGlassGrant::query()->sole();
        $this->assertSame(BreakGlassState::Requested, $grant->state());
        Notification::assertSentTo($companyAdmin->user, BreakGlassNotice::class);
        Notification::assertNotSentTo($employee->user, BreakGlassNotice::class);
        $this->get(route('platform.break-glass.people', $grant))->assertForbidden();
        $this->post(route('platform.break-glass.start', $grant), ['password' => 'password', 'code' => $this->codeFor($superAdmin)])->assertForbidden();

        $this->workIn($companyAdmin)->get(route('company.break-glass.index', $companyAdmin->company))->assertOk()->assertSee($grant->reason);
        $this->post(route('company.break-glass.decide', [$companyAdmin->company, $grant]), ['decision' => 'APPROVED'])->assertRedirect();
        $this->assertSame(BreakGlassState::Approved, $grant->refresh()->state());

        $this->actingAs($superAdmin)->post(route('platform.break-glass.start', $grant), ['password' => 'password', 'code' => $this->codeFor($superAdmin)])
            ->assertSessionHasNoErrors()->assertRedirect(route('platform.break-glass.show', $grant));
        $this->assertSame(60.0, $grant->refresh()->started_at->diffInMinutes($grant->expires_at));
        $this->get(route('platform.break-glass.people', $grant))->assertOk()->assertSee($employee->user->email);

        $this->post(route('platform.break-glass.end', $grant))->assertRedirect();
        $this->assertSame(BreakGlassState::Ended, $grant->refresh()->state());
        $this->get(route('platform.break-glass.people', $grant))->assertForbidden();

        foreach ([AuditEvent::BreakGlassRequested, AuditEvent::BreakGlassApproved, AuditEvent::BreakGlassStarted, AuditEvent::BreakGlassViewed, AuditEvent::BreakGlassEnded, AuditEvent::BreakGlassRefused] as $event) {
            $this->assertDatabaseHas('audit_logs', ['event' => $event->value, 'break_glass_grant_id' => $grant->id, 'company_id' => $grant->company_id]);
        }
        $this->assertCount(3, Notification::sent($companyAdmin->user, BreakGlassNotice::class), 'The company is told about the request, the start and the end.');
    }

    public function test_a_request_needs_the_password_and_a_second_factor(): void
    {
        $superAdmin = $this->superAdmin();
        $company = $this->company();
        $this->actingAs($superAdmin);

        $this->post(route('platform.break-glass.store'), $this->requestData($superAdmin, $company, ['password' => 'wrong']))->assertSessionHasErrors('password');
        $this->post(route('platform.break-glass.store'), $this->requestData($superAdmin, $company, ['code' => '000000']))
            ->assertSessionHasErrors('code')->assertSessionMissing('_old_input.code');

        $this->assertDatabaseCount('break_glass_grants', 0);
    }

    public function test_the_time_limits_are_enforced(): void
    {
        $superAdmin = $this->superAdmin();
        $company = $this->company();
        $this->actingAs($superAdmin);
        $emergency = ['emergency' => '1', 'category' => BreakGlassCategory::SecurityIncident->value];

        $this->post(route('platform.break-glass.store'), $this->requestData($superAdmin, $company, ['duration' => 61]))->assertSessionHasErrors('duration');
        $this->post(route('platform.break-glass.store'), $this->requestData($superAdmin, $company, ['duration' => 31, ...$emergency]))->assertSessionHasErrors('duration');
        $this->post(route('platform.break-glass.store'), $this->requestData($superAdmin, $company, ['duration' => 30, 'emergency' => '1']))->assertSessionHasErrors('emergency');
        $this->assertDatabaseCount('break_glass_grants', 0);

        $this->post(route('platform.break-glass.store'), $this->requestData($superAdmin, $company, ['duration' => 30, ...$emergency]))->assertSessionHasNoErrors();
        $this->assertSame(BreakGlassState::Active, BreakGlassGrant::query()->sole()->state());
    }

    public function test_an_emergency_starts_at_once_notifies_the_company_and_needs_a_review(): void
    {
        Notification::fake();
        $superAdmin = $this->superAdmin();
        $companyAdmin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $companyAdmin->company->forceFill(['locale' => 'en'])->save();
        $data = fn () => $this->requestData($superAdmin, $companyAdmin->company, ['duration' => 30, 'emergency' => '1', 'category' => BreakGlassCategory::SecurityIncident->value]);

        $this->actingAs($superAdmin)->post(route('platform.break-glass.store'), $data())->assertSessionHasNoErrors();
        $grant = BreakGlassGrant::query()->sole();
        Notification::assertSentTo($companyAdmin->user, BreakGlassNotice::class, fn (BreakGlassNotice $notice) => $notice->isEmergency && $notice->locale === 'en');
        $this->get(route('platform.break-glass.people', $grant))->assertOk();

        $this->post(route('platform.break-glass.store'), $data())->assertSessionHasErrors('emergency');
        $this->post(route('platform.break-glass.end', $grant));
        $this->post(route('platform.break-glass.review', $grant), ['note' => 'I reviewed myself.'])->assertForbidden();

        $this->workIn($companyAdmin)->post(route('company.break-glass.review', [$companyAdmin->company, $grant]), ['note' => 'Justified.'])->assertRedirect();
        $this->assertFalse($grant->refresh()->needsReview());
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::BreakGlassReviewed->value, 'actor_id' => $companyAdmin->user_id]);
    }

    public function test_nobody_approves_their_own_request_and_the_company_decides_first(): void
    {
        $requester = $this->superAdmin();
        $colleague = $this->superAdmin();
        $companyAdmin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $grant = BreakGlassGrant::factory()->create(['requested_by' => $requester, 'company_id' => $companyAdmin->company_id]);
        $withoutAdmin = BreakGlassGrant::factory()->create(['requested_by' => $requester, 'company_id' => $this->company('PT Contoh B')]);

        $this->actingAs($requester)->post(route('platform.break-glass.decide', $withoutAdmin), ['decision' => 'APPROVED'])->assertForbidden();
        $this->actingAs($colleague)->post(route('platform.break-glass.decide', $grant), ['decision' => 'APPROVED'])->assertForbidden();
        $this->post(route('platform.break-glass.decide', $withoutAdmin), ['decision' => 'APPROVED'])->assertRedirect();

        $this->assertSame(BreakGlassState::Requested, $grant->refresh()->state());
        $this->assertSame(BreakGlassState::Approved, $withoutAdmin->refresh()->state());
        $this->expectException(AuthorizationException::class);
        app(DecideBreakGlass::class)->handle($grant, $requester, true);
    }

    public function test_another_company_or_another_super_admin_cannot_use_or_decide_a_grant(): void
    {
        $grant = $this->activeGrant($this->superAdmin(), $this->company('PT Contoh A'));
        $open = BreakGlassGrant::factory()->create(['requested_by' => $this->superAdmin(), 'company_id' => $grant->company_id]);
        $otherAdmin = $this->member($this->company('PT Contoh B'), CompanyRole::CompanyAdmin);

        $this->actingAs($this->superAdmin())->get(route('platform.break-glass.people', $grant))->assertNotFound();

        $this->workIn($otherAdmin);
        $this->get(route('company.break-glass.index', $otherAdmin->company))->assertOk()->assertDontSee($grant->reason);
        $this->post(route('company.break-glass.decide', [$otherAdmin->company, $open]), ['decision' => 'APPROVED'])->assertNotFound();
        $this->post(route('company.break-glass.revoke', [$otherAdmin->company, $grant]))->assertNotFound();
        $this->assertSame(BreakGlassState::Active, $grant->refresh()->state());
    }

    public function test_access_expires_by_itself_and_the_expiry_is_recorded_once(): void
    {
        $superAdmin = $this->superAdmin();
        $grant = $this->activeGrant($superAdmin, $this->company());
        $this->actingAs($superAdmin)->get(route('platform.break-glass.people', $grant))->assertOk();

        $this->travel(29)->minutes();
        $this->get(route('platform.break-glass.people', $grant))->assertOk();
        $this->travel(29)->minutes();
        $this->get(route('platform.break-glass.people', $grant))->assertOk();
        $this->travel(3)->minutes();
        $this->get(route('platform.break-glass.people', $grant))->assertForbidden();

        $this->artisan('break-glass:record-expired')->assertSuccessful();
        $this->artisan('break-glass:record-expired')->assertSuccessful();
        $this->assertSame(1, AuditLog::query()->where('break_glass_grant_id', $grant->id)->where('event', AuditEvent::BreakGlassExpired)->count());
        $this->assertTrue($grant->refresh()->ended_at->equalTo($grant->expires_at));
    }

    public function test_access_covers_only_the_approved_areas_and_only_reading(): void
    {
        $superAdmin = $this->superAdmin();
        $member = $this->member($this->company());
        $grant = $this->activeGrant($superAdmin, $member->company);
        $this->actingAs($superAdmin);

        $this->get(route('platform.break-glass.audit', $grant))->assertForbidden();
        $this->post(route('platform.break-glass.people', $grant))->assertMethodNotAllowed();
        $this->get(route('company.home', $member->company))->assertNotFound();
        $this->get(route('company.members.index', $member->company))->assertNotFound();
        $this->get(route('platform.break-glass.people', $grant))->assertOk()->assertDontSee('wire:snapshot', false)->assertSee(__('platform.break_glass.read_only'));

        $context = app(CompanyContext::class);
        $context->enterReadOnly($member->company, $grant);
        $this->assertTrue(Gate::allows('viewAny', $member::class));
        $this->assertFalse(Gate::allows('suspend', $member));
        $this->expectException(ReadOnlyCompanyContext::class);
        $member->update(['display_name' => 'Changed']);
    }

    public function test_the_company_revokes_access_at_once(): void
    {
        $superAdmin = $this->superAdmin();
        $companyAdmin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $grant = $this->activeGrant($superAdmin, $companyAdmin->company);

        $this->workIn($companyAdmin)->post(route('company.break-glass.revoke', [$companyAdmin->company, $grant]))->assertRedirect();

        $this->assertSame(BreakGlassState::Revoked, $grant->refresh()->state());
        $this->actingAs($superAdmin)->get(route('platform.break-glass.people', $grant))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::BreakGlassRevoked->value, 'actor_id' => $companyAdmin->user_id]);
    }

    public function test_an_unanswered_request_lapses_after_a_day(): void
    {
        $companyAdmin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $grant = BreakGlassGrant::factory()->create(['requested_by' => $this->superAdmin(), 'company_id' => $companyAdmin->company_id, 'requested_at' => now()->subHours(25)]);

        $this->workIn($companyAdmin)->post(route('company.break-glass.decide', [$companyAdmin->company, $grant]), ['decision' => 'APPROVED'])->assertForbidden();

        $this->assertSame(BreakGlassState::Lapsed, $grant->refresh()->state());
    }
}
