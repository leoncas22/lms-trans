<?php

namespace App\Actions\Account;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

final class UpdateProfile
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(User $user, string $name): void
    {
        DB::transaction(function () use ($user, $name) {
            if ($user->fill(['name' => $name])->isDirty()) {
                $user->save();
                $this->audit->record(AuditEvent::ProfileUpdated, $user, subject: $user);
            }
        });
    }
}
