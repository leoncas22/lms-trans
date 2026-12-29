<?php

namespace Tests\Feature\Organization;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Support\Audit\AuditLogger;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Date;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class CompanyAuditLogTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private CompanyMembership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->member($this->company('PT Contoh A'), CompanyRole::CompanyAdmin);
        $this->admin->user->forceFill(['name' => 'Admin Satu'])->save();
    }

    private function record(AuditEvent $event, ?CompanyMembership $actor = null, array $changes = [], $subject = null): void
    {
        $actor ??= $this->admin;
        app(AuditLogger::class)->record($event, $actor->user, $actor->company_id, $subject, $changes);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function page(array $filters = [])
    {
        return $this->get(route('company.audit.index', [$this->admin->company, ...$filters]))->assertOk();
    }

    public function test_an_admin_sees_only_the_entries_of_the_active_company(): void
    {
        $inB = $this->member($this->company('PT Contoh B'), CompanyRole::CompanyAdmin, $this->admin->user);
        $own = Department::factory()->for($this->admin->company)->create(['name' => 'Milik A']);
        $foreign = Department::factory()->for($inB->company)->create(['name' => 'Milik B']);
        $this->record(AuditEvent::DepartmentCreated, subject: $own);
        $this->record(AuditEvent::DepartmentCreated, $inB, subject: $foreign);
        app(AuditLogger::class)->record(AuditEvent::PlatformRoleGranted, $this->superAdmin());
        $this->workIn($this->admin);

        $this->page()->assertSee('Milik A')->assertDontSee('Milik B');
        $this->assertStringNotContainsString(AuditEvent::PlatformRoleGranted->label(), strip_tags(preg_replace('#<select.*?</select>#s', '', $this->page()->getContent())));
    }

    public function test_the_filters_narrow_the_list(): void
    {
        $colleague = $this->member($this->admin->company);
        $colleague->user->forceFill(['name' => 'Rekan Dua'])->save();
        $department = Department::factory()->for($this->admin->company)->create(['name' => 'Gudang Utama']);
        Date::setTestNow('2026-03-10 18:00:00');
        $this->record(AuditEvent::DepartmentUpdated, subject: $department, changes: ['name' => ['before' => 'Nama Lama', 'after' => 'Gudang Utama']]);
        Date::setTestNow('2026-03-20 03:00:00');
        $this->record(AuditEvent::InvitationAccepted, $colleague);
        $this->workIn($this->admin);

        $this->page(['event' => 'department.updated'])->assertSee('Gudang Utama')->assertSee('Nama Lama');
        $this->page(['event' => 'invitation.accepted'])->assertDontSee('Nama Lama');
        $this->page(['q' => 'gudang'])->assertSee('Nama Lama');
        $this->page(['q' => 'rekan'])->assertDontSee('Nama Lama');
        $this->page(['actor' => $this->admin->user->public_id, 'event' => 'department.updated'])->assertSee('Nama Lama');
        $this->page(['actor' => $colleague->user->public_id])->assertDontSee('Nama Lama');
        // 18:00 UTC on the 10th is already the 11th in Jakarta.
        $this->page(['from' => '2026-03-11', 'to' => '2026-03-11'])->assertSee('Nama Lama');
        $this->page(['to' => '2026-03-10'])->assertDontSee('Nama Lama');
        $this->page(['from' => 'nonsense', 'event' => ['x'], 'actor' => 'y'])->assertOk();
    }

    public function test_only_known_fields_are_shown_and_platform_staff_keep_their_address_private(): void
    {
        $this->app['request']->server->set('REMOTE_ADDR', '198.51.100.7');
        $superAdmin = $this->superAdmin();
        app(AuditLogger::class)->record(AuditEvent::CompanyUpdated, $superAdmin, $this->admin->company_id, $this->admin->company, [
            'name' => ['before' => 'Nama Awal', 'after' => 'Nama Akhir'], 'password' => ['before' => null, 'after' => 'must-stay-hidden'], 'token' => 'must-stay-hidden',
        ]);
        $this->app['request']->server->set('REMOTE_ADDR', '203.0.113.5');
        $this->record(AuditEvent::DepartmentCreated);
        $this->workIn($this->admin);

        $this->page()->assertSee('Nama Akhir')->assertDontSee('must-stay-hidden')->assertSee('203.0.113.5')->assertDontSee('198.51.100.7')->assertDontSee($superAdmin->email);
    }

    public function test_other_roles_guests_and_the_platform_cannot_open_the_log(): void
    {
        $company = $this->admin->company;
        $this->get(route('company.audit.index', $company))->assertRedirect(route('login'));

        $this->workIn($this->member($company, [CompanyRole::Trainer, CompanyRole::Employee]))->get(route('company.audit.index', $company))->assertForbidden();
        $this->actingAs($this->superAdmin())->get(route('company.audit.index', $company))->assertNotFound();
    }

    public function test_there_is_no_way_to_change_or_delete_an_entry(): void
    {
        $this->workIn($this->admin);

        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->{$method}(route('company.audit.index', $this->admin->company))->assertMethodNotAllowed();
        }
    }
}
