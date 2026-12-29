<?php

namespace Tests\Feature\Account;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Livewire\Account\TwoFactorSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class TwoFactorSettingsTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private function pendingCode(): string
    {
        return app(Google2FA::class)->getCurrentOtp(Crypt::decryptString(session('two_factor.pending_secret')));
    }

    public function test_the_page_asks_for_the_password_again(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('account.security'))->assertRedirect(route('password.confirm'));

        $this->post(route('password.confirm.store'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->get(route('account.security'))->assertRedirect(route('password.confirm'));

        $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect(route('account.security'));
        $this->get(route('account.security'))->assertOk();

        $this->travel(16)->minutes();
        $this->get(route('account.security'))->assertRedirect(route('password.confirm'));
    }

    public function test_two_factor_is_active_only_after_a_code_from_the_new_device(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->confirmPassword();

        $component = Livewire::test(TwoFactorSettings::class)->call('beginSetup')->assertSee('<svg', false);
        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());

        $component->set('code', '000000')->call('confirmSetup')->assertHasErrors('code');
        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());

        $component->set('code', $this->pendingCode())->call('confirmSetup')->assertHasNoErrors();
        $user->refresh();
        $this->assertTrue($user->hasEnabledTwoFactorAuthentication());
        $this->assertCount(8, $user->recoveryCodes());
        $component->assertSee($user->recoveryCodes()[0]);
        $component->call('$refresh')->assertDontSee($user->recoveryCodes()[0]);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::TwoFactorEnabled->value, 'actor_id' => $user->id]);
    }

    public function test_the_secret_and_recovery_codes_are_encrypted_in_the_database(): void
    {
        $user = $this->userWithTwoFactor();
        $row = DB::table('users')->find($user->id);

        $this->assertStringNotContainsString($this->secretOf($user), $row->two_factor_secret);
        $this->assertStringNotContainsString($user->recoveryCodes()[0], $row->two_factor_recovery_codes);
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());
    }

    public function test_actions_are_refused_when_the_password_was_not_confirmed_recently(): void
    {
        $user = $this->userWithTwoFactor();
        $this->actingAs($user);

        Livewire::test(TwoFactorSettings::class)
            ->set('code', $this->codeFor($user))->call('disable')->assertRedirect(route('password.confirm'));

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_disabling_needs_a_valid_code(): void
    {
        $user = $this->userWithTwoFactor();
        $this->actingAs($user)->confirmPassword();

        $component = Livewire::test(TwoFactorSettings::class)->set('code', '000000')->call('disable')->assertHasErrors('code');
        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());

        $component->set('code', $this->codeFor($user))->call('disable')->assertHasNoErrors();
        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::TwoFactorDisabled->value, 'actor_id' => $user->id]);
    }

    public function test_privileged_accounts_cannot_disable_two_factor(): void
    {
        $companyAdmin = $this->member($this->company(), CompanyRole::CompanyAdmin)->user;

        foreach ([$this->superAdmin(), $companyAdmin] as $user) {
            $this->actingAs($user)->confirmPassword();
            Livewire::test(TwoFactorSettings::class)->set('code', $this->codeFor($user))->call('disable')->assertForbidden();
            $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
        }
    }

    public function test_replacing_the_device_keeps_the_old_one_until_the_new_one_is_confirmed(): void
    {
        $user = $this->superAdmin();
        $oldSecret = $this->secretOf($user);
        $this->actingAs($user)->confirmPassword();

        $component = Livewire::test(TwoFactorSettings::class)->call('beginSetup')->assertHasErrors('code');
        $this->assertNull(session('two_factor.pending_secret'));

        $component->set('code', $this->codeFor($user))->call('beginSetup')->assertHasNoErrors();
        $this->assertSame($oldSecret, $this->secretOf($user));

        $component->set('code', $this->pendingCode())->call('confirmSetup')->assertHasNoErrors();
        $this->assertNotSame($oldSecret, $this->secretOf($user));
    }

    public function test_new_recovery_codes_replace_the_old_ones(): void
    {
        $user = $this->userWithTwoFactor();
        $old = $user->recoveryCodes();
        $this->actingAs($user)->confirmPassword();

        Livewire::test(TwoFactorSettings::class)->set('code', $this->codeFor($user))->call('regenerateRecoveryCodes')->assertHasNoErrors();

        $this->assertSame([], array_intersect($old, $user->fresh()->recoveryCodes()));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::RecoveryCodesRegenerated->value, 'actor_id' => $user->id]);
    }

    public function test_an_administrator_without_two_factor_reaches_only_the_security_page(): void
    {
        $membership = $this->member($this->company(), CompanyRole::CompanyAdmin, User::factory()->create());
        $superAdmin = $this->superAdmin();
        $superAdmin->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();

        $this->actingAs($membership->user);
        $this->get(route('companies.index'))->assertRedirect(route('account.security'));
        $this->post(route('companies.select', $membership->company))->assertRedirect(route('account.security'));
        $this->actingAs($superAdmin)->get(route('platform.home'))->assertRedirect(route('account.security'));
        $this->confirmPassword()->get(route('account.security'))->assertOk();
    }
}
