<?php

namespace Tests\Feature\Tenancy;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Models\CompanyMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BrowsesLikeAPerson;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class CompanySwitchingTest extends TestCase
{
    use BrowsesLikeAPerson, CreatesIdentities, DatabaseTransactions;

    public function test_a_person_with_one_company_goes_straight_in(): void
    {
        $membership = $this->member($this->company());

        $this->actingAs($membership->user)->get(route('home'))->assertRedirect(route('company.home', $membership->company));
        $this->get(route('company.home', $membership->company))->assertOk()->assertSee($membership->company->name);

        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::CompanySelected->value, 'company_id' => $membership->company_id, 'actor_id' => $membership->user_id]);
    }

    public function test_a_person_with_several_companies_must_choose(): void
    {
        $first = $this->member($this->company('PT Contoh A'));
        $second = $this->member($this->company('PT Contoh B'), CompanyRole::Trainer, $first->user);
        $foreign = $this->company('PT Contoh C');

        $this->actingAs($first->user)->get(route('home'))->assertRedirect(route('companies.index'));
        $this->get(route('companies.index'))->assertOk()
            ->assertSee('PT Contoh A')->assertSee('PT Contoh B')->assertDontSee($foreign->name);

        $this->post(route('companies.select', $second->company))->assertRedirect(route('company.home', $second->company));
        $this->get(route('company.home', $second->company))->assertOk();
    }

    public function test_a_person_without_a_company_sees_an_explanation(): void
    {
        $this->actingAs(User::factory()->create())->get(route('home'))->assertRedirect(route('companies.index'));
        $this->get(route('companies.index'))->assertOk()->assertSee(__('companies.none.title'));
    }

    public function test_an_address_of_another_own_company_asks_before_switching(): void
    {
        $a = $this->member($this->company('PT Contoh A'));
        $b = $this->member($this->company('PT Contoh B'), CompanyRole::Employee, $a->user);
        $this->workIn($a);

        $this->get(route('company.home', $b->company))->assertStatus(409)
            ->assertSee('PT Contoh A')->assertSee('PT Contoh B');
        $this->get(route('company.home', $a->company))->assertOk();

        $this->post(route('companies.select', $b->company))->assertRedirect();
        $this->get(route('company.home', $b->company))->assertOk();
        $this->get(route('company.home', $a->company))->assertStatus(409);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::CompanySwitched->value, 'company_id' => $b->company_id]);
    }

    public function test_a_company_without_a_membership_does_not_exist_for_the_person(): void
    {
        $membership = $this->member($this->company());
        $foreign = $this->company('PT Contoh B');
        $this->workIn($membership);

        $this->get(route('company.home', $foreign))->assertNotFound()->assertDontSee('PT Contoh B');
        $this->post(route('companies.select', $foreign))->assertNotFound();
        $this->get('/c/'.$foreign->id)->assertNotFound();
        $this->get('/c/unknown')->assertNotFound();
        $this->get(route('company.home', $membership->company))->assertOk();
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::CompanyAccessRefused->value, 'actor_id' => $membership->user_id, 'company_id' => null]);
    }

    public function test_a_company_sent_by_the_browser_is_ignored(): void
    {
        $membership = $this->member($this->company());
        $foreign = $this->company('PT Contoh B');
        $this->actingAs($membership->user);

        $this->post(route('companies.select', $membership->company), ['company_id' => $foreign->id, 'company' => $foreign->public_id])
            ->assertRedirect(route('company.home', $membership->company));

        $this->assertSame($membership->id, session('active_membership_id'));
    }

    /**
     * @return array<string, array{\Closure}>
     */
    public static function reasonsToLoseAccess(): array
    {
        return [
            'membership suspended' => [fn (CompanyMembership $m) => $m->forceFill(['status' => MembershipStatus::Suspended])->save()],
            'membership ended' => [fn (CompanyMembership $m) => $m->forceFill(['status' => MembershipStatus::Ended])->save()],
            'membership expired' => [fn (CompanyMembership $m) => $m->forceFill(['expires_at' => now()->subMinute()])->save()],
            'no role left' => [fn (CompanyMembership $m) => $m->roles->each->delete()],
            'company suspended' => [fn (CompanyMembership $m) => $m->company->forceFill(['status' => 'SUSPENDED'])->save()],
        ];
    }

    #[DataProvider('reasonsToLoseAccess')]
    public function test_lost_access_works_from_the_next_request_and_clears_the_selection(\Closure $loseAccess): void
    {
        $a = $this->member($this->company('PT Contoh A'));
        $b = $this->member($this->company('PT Contoh B'), CompanyRole::Employee, $a->user);
        $this->workIn($a)->get(route('company.home', $a->company))->assertOk();

        $loseAccess($a);

        $this->get(route('company.home', $a->company))->assertNotFound();
        $this->assertNull(session('active_membership_id'));
        $this->post(route('companies.select', $a->company))->assertNotFound();
        $this->post(route('companies.select', $b->company))->assertRedirect();
        $this->get(route('company.home', $b->company))->assertOk();
    }

    public function test_the_session_identifier_changes_when_a_company_is_selected(): void
    {
        $this->useRealSessions();
        $a = $this->member($this->company('PT Contoh A'), CompanyRole::Employee, User::factory()->create());
        $b = $this->member($this->company('PT Contoh B'), CompanyRole::Employee, $a->user);
        $this->signIn($a->user);
        $before = $this->sessionCookie;

        $this->browse('POST', route('companies.select', $b->company))->assertRedirect();

        $this->assertNotSame($before, $this->sessionCookie);
        $this->assertDatabaseMissing('sessions', ['id' => $before]);
        $this->browse('GET', route('company.home', $b->company))->assertOk();
    }

    public function test_a_super_admin_cannot_enter_a_company_even_with_a_leftover_membership(): void
    {
        $admin = $this->superAdmin();
        $membership = $this->member($this->company(), CompanyRole::CompanyAdmin, $admin);

        $this->actingAs($admin)->get(route('home'))->assertRedirect(route('platform.home'));
        $this->get(route('company.home', $membership->company))->assertNotFound();
        $this->post(route('companies.select', $membership->company))->assertNotFound();
    }
}
