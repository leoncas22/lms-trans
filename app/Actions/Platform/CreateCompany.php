<?php

namespace App\Actions\Platform;

use App\Actions\Organization\CreateInvitation;
use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateCompany
{
    public function __construct(private CreateInvitation $createInvitation, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $profile
     *
     * @throws ValidationException
     */
    public function handle(array $profile, User $actor, ?string $adminEmail = null): Company
    {
        return DB::transaction(function () use ($profile, $actor, $adminEmail) {
            $company = (new Company($profile))->forceFill(['status' => CompanyStatus::Active]);
            $company->save();
            $this->audit->record(AuditEvent::CompanyCreated, $actor, $company->id, $company, [
                'name' => ['before' => null, 'after' => $company->name],
                'code' => ['before' => null, 'after' => $company->code],
            ]);

            if ($adminEmail !== null) {
                try {
                    $this->createInvitation->handle($company, $actor, $adminEmail, [CompanyRole::CompanyAdmin]);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['admin_email' => $exception->getMessage()]);
                }
            }

            return $company;
        });
    }
}
