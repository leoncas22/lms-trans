<?php

namespace Tests\Feature\Organization;

use App\Enums\CompanyRole;
use App\Enums\MembershipStatus;
use App\Livewire\Organization\MemberDirectory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class MemberDirectoryTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    public function test_an_admin_suspends_and_reactivates_a_member(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $member = $this->member($admin->company);
        $this->actingAs($admin->user);
        $this->enterContext($admin);

        $component = Livewire::test(MemberDirectory::class)->call('suspend', $member->public_id)->assertHasNoErrors();
        $this->assertSame(MembershipStatus::Suspended, $member->fresh()->status);

        $component->call('reactivate', $member->public_id);
        $this->assertSame(MembershipStatus::Active, $member->fresh()->status);
    }

    public function test_an_admin_cannot_suspend_themselves(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $this->member($admin->company, CompanyRole::CompanyAdmin);
        $this->actingAs($admin->user);
        $this->enterContext($admin);

        Livewire::test(MemberDirectory::class)->call('suspend', $admin->public_id)->assertForbidden();
    }

    public function test_search_finds_a_name_and_treats_wildcards_as_text(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $member = $this->member($admin->company);
        $member->user->forceFill(['name' => 'Alex Morgan'])->save();
        $this->actingAs($admin->user);
        $this->enterContext($admin);

        Livewire::test(MemberDirectory::class)
            ->set('search', 'morgan')->assertSee('Alex Morgan')->assertDontSee($admin->user->email)
            ->set('search', '%')->assertDontSee('Alex Morgan')->assertSee(__('companies.members.no_results'));
    }
}
