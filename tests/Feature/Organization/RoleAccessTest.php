<?php

namespace Tests\Feature\Organization;

use App\Enums\CompanyRole;
use App\Support\Tenancy\CompanyContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    /**
     * @return array<string, array{list<CompanyRole>, bool, bool, bool}>
     */
    public static function roles(): array
    {
        return [
            'company admin' => [[CompanyRole::CompanyAdmin], true, true, false],
            'trainer' => [[CompanyRole::Trainer], false, true, false],
            'employee' => [[CompanyRole::Employee], false, false, true],
            'trainer and employee' => [[CompanyRole::Trainer, CompanyRole::Employee], false, true, true],
            'all roles' => [CompanyRole::cases(), true, true, true],
        ];
    }

    /**
     * @param  list<CompanyRole>  $roles
     */
    #[DataProvider('roles')]
    public function test_roles_add_up_inside_the_active_company(array $roles, bool $managesPeople, bool $administers, bool $learns): void
    {
        $member = $this->member($this->company(), $roles);
        $colleague = $this->member($member->company);
        $this->workIn($member);

        $this->get(route('company.home', $member->company))->assertOk();
        $this->get(route('company.members.index', $member->company))->assertStatus($managesPeople ? 200 : 403);
        $this->get(route('company.members.show', [$member->company, $colleague]))->assertStatus($managesPeople ? 200 : 403);
        $this->get(route('company.members.show', [$member->company, $member]))->assertOk();
        $this->get(route('company.break-glass.index', $member->company))->assertStatus($managesPeople ? 200 : 403);

        $this->enterContext($member);
        $this->assertSame($administers, Gate::forUser($member->user)->allows('enter-administration'));
        $this->assertSame($learns, Gate::forUser($member->user)->allows('enter-learning'));
    }

    public function test_gates_deny_without_a_company_and_for_another_person(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $this->assertFalse(Gate::forUser($admin->user)->allows('enter-administration'));

        $this->enterContext($admin);
        $this->assertFalse(Gate::forUser($this->superAdmin())->allows('enter-administration'));

        app(CompanyContext::class)->clear();
        $this->assertFalse(Gate::forUser($admin->user)->allows('an-ability-nobody-defined'));
    }

    public function test_company_roles_open_no_platform_page(): void
    {
        foreach (CompanyRole::cases() as $role) {
            $this->actingAs($this->member($this->company(), $role)->user);
            $this->get(route('platform.home'))->assertNotFound();
            $this->get(route('platform.accounts'))->assertNotFound();
            $this->get(route('platform.break-glass.index'))->assertNotFound();
        }
    }

    public function test_a_super_admin_reaches_the_platform_but_no_company_page(): void
    {
        $company = $this->company();
        $member = $this->member($company);
        $this->actingAs($this->superAdmin());

        $this->get(route('platform.home'))->assertOk();
        $this->get(route('company.home', $company))->assertNotFound();
        $this->get(route('company.members.index', $company))->assertNotFound();
        $this->get(route('company.members.show', [$company, $member]))->assertNotFound();
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $company = $this->company();

        foreach ([route('home'), route('companies.index'), route('company.home', $company), route('platform.home')] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }
}
