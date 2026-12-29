<?php

namespace Tests\Feature\Tenancy;

use App\Models\BreakGlassGrant;
use App\Models\CompanyMembership;
use App\Support\Tenancy\CompanyContext;
use App\Support\Tenancy\CrossCompanyWrite;
use App\Support\Tenancy\MissingCompanyContext;
use App\Support\Tenancy\ReadOnlyCompanyContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class CompanyScopeTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    public function test_a_query_without_a_company_context_throws_instead_of_returning_rows(): void
    {
        $this->member($this->company());

        $this->expectException(MissingCompanyContext::class);

        CompanyMembership::query()->get();
    }

    public function test_a_query_returns_only_the_active_company_for_a_person_with_two_companies(): void
    {
        $inA = $this->member($this->company());
        $inB = $this->member($this->company('PT Contoh B'), user: $inA->user);

        $this->enterContext($inA);

        $this->assertSame([$inA->id], CompanyMembership::query()->pluck('id')->all());
        $this->assertNull(CompanyMembership::query()->find($inB->id));
        $this->assertNull(CompanyMembership::query()->firstWhere('public_id', $inB->public_id));
    }

    public function test_a_record_cannot_be_created_for_or_moved_to_another_company(): void
    {
        $inA = $this->member($this->company());
        $companyB = $this->company('PT Contoh B');
        $this->enterContext($inA);

        try {
            $this->member($companyB);
            $this->fail('A membership of company B was created from company A.');
        } catch (CrossCompanyWrite) {
        }

        $this->expectException(CrossCompanyWrite::class);
        $inA->forceFill(['company_id' => $companyB->id])->save();
    }

    public function test_a_read_only_context_refuses_to_save_and_delete(): void
    {
        $membership = $this->member($this->company());
        $grant = BreakGlassGrant::factory()->for($membership->company)->for($this->superAdmin(), 'requester')->active()->create();
        app(CompanyContext::class)->enterReadOnly($membership->company, $grant);

        try {
            $membership->forceFill(['display_name' => 'Changed'])->save();
            $this->fail('A read-only context saved a record.');
        } catch (ReadOnlyCompanyContext) {
        }

        $this->expectException(ReadOnlyCompanyContext::class);
        $membership->delete();
    }
}
