<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Enums\PlatformRole;
use App\Models\PlatformRoleAssignment;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Always creates a new account: a platform role is never added to an account that may belong to a company.
 * The address counts as verified, because only someone with access to the server can run the command.
 */
final class CreateSuperAdmin
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(string $name, string $email, #[\SensitiveParameter] string $password): User
    {
        return DB::transaction(function () use ($name, $email, $password) {
            $user = User::query()->forceCreate([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'email_verified_at' => now(),
            ]);

            PlatformRoleAssignment::query()->forceCreate(['user_id' => $user->id, 'role' => PlatformRole::SuperAdmin]);
            $this->audit->record(AuditEvent::PlatformRoleGranted, subject: $user, changes: ['role' => PlatformRole::SuperAdmin->value]);

            return $user;
        });
    }
}
