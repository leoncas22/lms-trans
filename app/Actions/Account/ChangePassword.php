<?php

namespace App\Actions\Account;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Notifications\Account\AccountNotice;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

final class ChangePassword
{
    public function __construct(private RevokeSessions $revokeSessions, private AuditLogger $audit) {}

    /** Every other session ends. The person stays signed in here. */
    public function handle(User $user, #[\SensitiveParameter] string $password, string $currentSession): void
    {
        DB::transaction(function () use ($user, $password, $currentSession) {
            $user->forceFill(['password' => $password])->save();
            DB::table(config('auth.passwords.users.table'))->where('email', $user->email)->delete();
            $this->audit->record(AuditEvent::PasswordChanged, $user, subject: $user);
            $this->revokeSessions->handle($user, except: $currentSession);
            AccountNotice::send($user, 'password_changed');
        });
    }
}
