<?php

namespace App\Actions\Account;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Notifications\Account\AccountNotice;
use App\Notifications\Account\ConfirmNewEmail;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/** Sign-in keeps using the old address until the new one is confirmed through a link sent to it. */
final class ChangeEmail
{
    public function __construct(private RevokeSessions $revokeSessions, private AuditLogger $audit) {}

    /** An address that already has an account gets no email. The person sees the same answer either way. */
    public function request(User $user, string $email): void
    {
        DB::transaction(function () use ($user, $email) {
            $user->forceFill(['pending_email' => $email])->save();
            $this->audit->record(AuditEvent::EmailChangeRequested, $user, subject: $user);

            if (! User::query()->where('email', $email)->exists()) {
                ConfirmNewEmail::send($user);
            }
        });
    }

    public function cancel(User $user): void
    {
        $user->forceFill(['pending_email' => null])->save();
    }

    /** Returns false when the link no longer matches the address that is waiting, or someone else has it now. */
    public function confirm(User $user, string $hash, string $currentSession): bool
    {
        return DB::transaction(function () use ($user, $hash, $currentSession) {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $locked->canSignIn()
                || $locked->pending_email === null
                || ! hash_equals(ConfirmNewEmail::hashFor($locked), $hash)
                || User::query()->where('email', $locked->pending_email)->whereKeyNot($locked->id)->exists()) {
                return false;
            }

            $previous = $locked->email;
            $locked->forceFill(['email' => $locked->pending_email, 'pending_email' => null, 'email_verified_at' => now()])->save();
            DB::table(config('auth.passwords.users.table'))->where('email', $previous)->delete();
            $this->audit->record(AuditEvent::EmailChanged, $locked, subject: $locked);
            $this->revokeSessions->handle($locked, except: $currentSession);
            AccountNotice::send($locked, 'email_changed', $previous);

            return true;
        });
    }
}
