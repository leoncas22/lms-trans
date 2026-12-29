<?php

namespace App\Listeners;

use App\Actions\Account\RevokeSessions;
use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/** Several of these events carry a password or a code. Only the event itself and the account are recorded. */
final class RecordAuthenticationEvents
{
    public function __construct(private AuditLogger $audit, private RevokeSessions $revokeSessions) {}

    /**
     * @return array<class-string, string>
     */
    public function subscribe(): array
    {
        return [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Lockout::class => 'onLockout',
            Logout::class => 'onLogout',
            PasswordReset::class => 'onPasswordReset',
            Verified::class => 'onVerified',
            TwoFactorAuthenticationConfirmed::class => 'onTwoFactorConfirmed',
            TwoFactorAuthenticationDisabled::class => 'onTwoFactorDisabled',
            TwoFactorAuthenticationFailed::class => 'onTwoFactorFailed',
            RecoveryCodeReplaced::class => 'onRecoveryCodeUsed',
            RecoveryCodesGenerated::class => 'onRecoveryCodesGenerated',
        ];
    }

    /** The password was typed a moment ago, so it also counts as confirmed for sensitive settings. */
    public function onLogin(Login $event): void
    {
        session()->put('auth.password_confirmed_at', Date::now()->unix());
        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        $this->audit->record(AuditEvent::LoginSucceeded, $event->user, subject: $event->user);
    }

    /** The provider hides locked accounts, so the account is looked up again to record whom the attempt concerned. */
    public function onFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;
        $user = $event->user ?? (is_string($email) ? User::query()->firstWhere('email', Str::lower($email)) : null);

        $this->audit->record(
            AuditEvent::LoginFailed,
            subject: $user,
            changes: match (true) {
                $user === null || $user->canSignIn() => [],
                $user->isActive() => ['account' => 'password_reset_required'],
                default => ['account' => 'locked'],
            },
        );
    }

    public function onLockout(Lockout $event): void
    {
        $email = $event->request->input('email');

        $this->audit->record(
            AuditEvent::LoginThrottled,
            subject: is_string($email) ? User::query()->firstWhere('email', Str::lower($email)) : null,
        );
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user !== null) {
            $this->audit->record(AuditEvent::LoggedOut, $event->user, subject: $event->user);
        }
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        $this->audit->record(AuditEvent::PasswordReset, $event->user, subject: $event->user);
        $this->revokeSessions->handle($event->user);
    }

    public function onVerified(Verified $event): void
    {
        $this->audit->record(AuditEvent::EmailVerified, $event->user, subject: $event->user);
    }

    public function onTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->audit->record(AuditEvent::TwoFactorEnabled, $event->user, subject: $event->user);
    }

    public function onTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->audit->record(AuditEvent::TwoFactorDisabled, $event->user, subject: $event->user);
    }

    public function onTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        $this->audit->record(AuditEvent::TwoFactorFailed, subject: $event->user);
    }

    public function onRecoveryCodeUsed(RecoveryCodeReplaced $event): void
    {
        $this->audit->record(AuditEvent::RecoveryCodeUsed, $event->user, subject: $event->user);
    }

    public function onRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        $this->audit->record(AuditEvent::RecoveryCodesRegenerated, $event->user, subject: $event->user);
    }
}
