<?php

namespace Tests\Feature\Platform;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\Invitation;
use App\Notifications\Organization\InvitationLink;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class CompanyManagementTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function profile(array $changes = []): array
    {
        return [
            'name' => 'PT Contoh Baru',
            'company_code' => 'contoh-01',
            'email' => 'Info@Example.com',
            'phone' => '+62 21 555 0100',
            'address' => 'Jalan Contoh 1',
            'timezone' => 'Asia/Makassar',
            'locale' => 'id',
            ...$changes,
        ];
    }

    private function actingAsSuperAdmin(): static
    {
        $this->actingAs($this->superAdmin());

        return $this->confirmPassword();
    }

    public function test_a_super_admin_creates_a_company(): void
    {
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.store'), $this->profile())->assertSessionHasNoErrors()->assertRedirect();

        $company = Company::query()->where('code', 'CONTOH-01')->sole();
        $this->assertSame(CompanyStatus::Active, $company->status);
        $this->assertSame('info@example.com', $company->email);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::CompanyCreated->value, 'company_id' => $company->id, 'actor_id' => auth()->id()]);
        $this->get(route('platform.companies.show', $company))->assertOk()->assertSee('Jalan Contoh 1')->assertSee(__('platform.companies.no_admin'));
    }

    public function test_the_first_administrator_can_be_invited_together_with_the_company(): void
    {
        Notification::fake();
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.store'), $this->profile(['admin_email' => 'First.Admin@example.com']))->assertSessionHasNoErrors();

        $company = Company::query()->where('code', 'CONTOH-01')->sole();
        $invitation = Invitation::query()->withoutGlobalScopes()->where('company_id', $company->id)->sole();
        $this->assertSame('first.admin@example.com', $invitation->email);
        $this->assertDatabaseHas('invitation_roles', ['invitation_id' => $invitation->id, 'role' => CompanyRole::CompanyAdmin->value]);
        Notification::assertSentOnDemand(InvitationLink::class);
    }

    public function test_nothing_is_created_when_the_first_administrator_cannot_be_invited(): void
    {
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.store'), $this->profile(['admin_email' => auth()->user()->email]))->assertSessionHasErrors('admin_email');

        $this->assertDatabaseMissing('companies', ['code' => 'CONTOH-01']);
    }

    public function test_a_company_code_is_unique_without_regard_to_case(): void
    {
        Company::factory()->create(['code' => 'CONTOH-01']);
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.store'), $this->profile())->assertSessionHasErrors('company_code');

        $this->assertSame(1, Company::query()->where('code', 'CONTOH-01')->count());
    }

    #[TestWith(['company_code', 'has space'])]
    #[TestWith(['company_code', ''])]
    #[TestWith(['name', ''])]
    #[TestWith(['timezone', 'Mars/Base'])]
    #[TestWith(['locale', 'fr'])]
    #[TestWith(['email', 'not-an-address'])]
    #[TestWith(['phone', 'call me'])]
    public function test_an_invalid_profile_is_refused(string $field, string $value): void
    {
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.store'), $this->profile([$field => $value]))->assertSessionHasErrors($field);
    }

    public function test_a_profile_is_edited_and_the_difference_is_recorded(): void
    {
        $company = Company::factory()->create(['name' => 'PT Contoh Lama', 'code' => 'CONTOH-01']);
        $this->actingAsSuperAdmin();

        $this->put(route('platform.companies.update', $company), $this->profile(['status' => 'ARCHIVED']))->assertSessionHasNoErrors();

        $this->assertSame('PT Contoh Baru', $company->fresh()->name);
        $this->assertSame(CompanyStatus::Active, $company->fresh()->status);
        $entry = $company->auditEntries()->where('event', AuditEvent::CompanyUpdated)->sole();
        $this->assertSame(['before' => 'PT Contoh Lama', 'after' => 'PT Contoh Baru'], $entry->changes['name']);
        $this->assertArrayNotHasKey('code', $entry->changes);
    }

    public function test_the_directory_searches_filters_and_paginates(): void
    {
        Company::factory()->create(['name' => 'PT Alfa Uji', 'code' => 'ALFA-UJI']);
        Company::factory()->suspended()->create(['name' => 'PT Beta Uji', 'code' => 'BETA-UJI']);
        Company::factory()->count(21)->sequence(fn ($sequence) => ['name' => 'PT Halaman '.str_pad((string) $sequence->index, 2, '0', STR_PAD_LEFT)])->create();
        $this->actingAsSuperAdmin();

        $this->get(route('platform.companies.index', ['q' => 'alfa-u']))->assertOk()->assertSee('PT Alfa Uji')->assertDontSee('PT Beta Uji');
        $this->get(route('platform.companies.index', ['q' => 'Uji', 'status' => 'SUSPENDED']))->assertSee('PT Beta Uji')->assertDontSee('PT Alfa Uji');
        $this->get(route('platform.companies.index', ['q' => 'Halaman']))->assertSee('PT Halaman 00')->assertDontSee('PT Halaman 20');
        $this->get(route('platform.companies.index', ['q' => 'Halaman', 'page' => 2]))->assertSee('PT Halaman 20');
        $this->get(route('platform.companies.index', ['q' => '%']))->assertSee(__('platform.companies.no_results'));
        $this->get(route('platform.companies.index', ['status' => ['x'], 'q' => ['y']]))->assertOk();
    }

    #[TestWith([CompanyStatus::Suspended])]
    #[TestWith([CompanyStatus::Archived])]
    public function test_a_company_that_is_not_active_cannot_be_used_and_keeps_its_data(CompanyStatus $status): void
    {
        $member = $this->member($this->company());
        $this->actingAsSuperAdmin();
        $this->post(route('platform.companies.status', $member->company), ['status' => $status->value])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_memberships', ['id' => $member->id, 'status' => 'ACTIVE']);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::CompanyStatusChanged->value, 'company_id' => $member->company_id]);
        $this->actingAs($member->user)->get(route('company.home', $member->company))->assertNotFound();
        $this->get(route('companies.index'))->assertDontSee($member->company->name);

        $this->actingAsSuperAdmin();
        $this->post(route('platform.companies.status', $member->company), ['status' => 'ACTIVE'])->assertSessionHasNoErrors();
        $this->assertNull($member->company->fresh()->suspended_at);
        $this->assertNull($member->company->fresh()->archived_at);
        $this->actingAs($member->user)->get(route('company.home', $member->company))->assertOk();
    }

    public function test_an_archived_company_cannot_be_suspended(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Archived, 'archived_at' => now()]);
        $this->actingAsSuperAdmin();

        $this->post(route('platform.companies.status', $company), ['status' => 'SUSPENDED'])->assertSessionHasErrors('status');

        $this->assertSame(CompanyStatus::Archived, $company->fresh()->status);
    }

    public function test_only_a_super_admin_reaches_company_management(): void
    {
        $admin = $this->member($this->company(), CompanyRole::cases());
        $company = $admin->company;
        $this->workIn($admin)->confirmPassword();

        $this->get(route('platform.companies.index'))->assertNotFound();
        $this->get(route('platform.companies.create'))->assertNotFound();
        $this->post(route('platform.companies.store'), $this->profile())->assertNotFound();
        $this->get(route('platform.companies.show', $company))->assertNotFound();
        $this->put(route('platform.companies.update', $company), $this->profile())->assertNotFound();
        $this->post(route('platform.companies.status', $company), ['status' => 'SUSPENDED'])->assertNotFound();

        $this->assertSame($company->name, $company->fresh()->name);
        $this->assertSame(CompanyStatus::Active, $company->fresh()->status);
        $this->assertDatabaseMissing('companies', ['code' => 'CONTOH-01']);
    }

    public function test_the_company_pages_of_the_platform_show_no_employees(): void
    {
        $admin = $this->member($this->company(), CompanyRole::CompanyAdmin);
        $employee = $this->member($admin->company);
        $this->actingAsSuperAdmin();

        foreach (['platform.companies.show', 'platform.companies.edit', 'platform.companies.administrators.index'] as $route) {
            $this->get(route($route, $admin->company))->assertOk()->assertDontSee($employee->user->email)->assertDontSee($employee->user->name);
        }
    }
}
