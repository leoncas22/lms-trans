<?php

/*
 * One action in a process and a database connection of its own, started by Tests\Concerns\RunsConcurrently.
 * Prints the number of its connection, performs the action and prints how it ended.
 */

use App\Actions\Account\ResetUserPassword;
use App\Actions\Organization\AcceptInvitation;
use App\Actions\Organization\ChangeCatalogStatus;
use App\Actions\Organization\CreateInvitation;
use App\Actions\Organization\SavePosition;
use App\Actions\Organization\SuspendMembership;
use App\Actions\Organization\UpdateMembership;
use App\Actions\Platform\AffectedCompaniesChanged;
use App\Actions\Platform\ChangeAccountStatus;
use App\Actions\Platform\RevokeCompanyAdmin;
use App\Enums\CompanyRole;
use App\Enums\LockType;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Department;
use App\Models\Invitation;
use App\Models\Position;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Queries\Organization\ActiveCompanyAdmins;
use App\Support\Tenancy\CompanyContext;
use App\Support\TestDatabaseGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\FakeUncompromisedVerifier;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$app->instance(UncompromisedVerifier::class, new FakeUncompromisedVerifier);
TestDatabaseGuard::assertSafe($app);
TestDatabaseGuard::assertServer();

[, $action, $subjectId, $actorId] = $argv;
$actor = User::query()->findOrFail($actorId);
$companyRecord = fn (string $model) => $model::query()->withoutGlobalScope(CompanyScope::class)
    ->when($model !== Department::class, fn ($query) => $query->with(['roles' => fn ($roles) => $roles->withoutGlobalScope(CompanyScope::class)]))
    ->findOrFail($subjectId);

// Everything the page would have loaded before the action is loaded before the other side goes on.
$run = match ($action) {
    'suspend' => (fn (CompanyMembership $member) => fn () => app(SuspendMembership::class)->handle($member, $actor))($companyRecord(CompanyMembership::class)),
    'revoke' => (fn (CompanyMembership $member) => fn () => app(RevokeCompanyAdmin::class)->handle($member, $actor))($companyRecord(CompanyMembership::class)),
    'lock-account' => (fn (User $account) => fn () => app(ChangeAccountStatus::class)->lock($account, $actor, LockType::Administrative, 'Suspected theft.', []))(User::query()->findOrFail($subjectId)),
    'security-lock', 'administrative-lock' => (function (User $account) use ($action, $actor) {
        $type = $action === 'security-lock' ? LockType::Security : LockType::Administrative;
        $affected = app(ActiveCompanyAdmins::class)->soleMembershipsOf($account)->map(fn (CompanyMembership $membership) => $membership->company->public_id)->all();

        return fn () => app(ChangeAccountStatus::class)->lock($account, $actor, $type, 'Suspected theft.', $affected);
    })(User::query()->findOrFail($subjectId)),
    'escalate' => (fn (User $account) => fn () => app(ChangeAccountStatus::class)->escalate($account, $actor, 'Suspected theft.'))(User::query()->findOrFail($subjectId)),
    'unlock' => (fn (User $account) => fn () => app(ChangeAccountStatus::class)->unlock($account, $actor))(User::query()->findOrFail($subjectId)),
    'reset-password' => (fn (User $account) => fn () => app(ResetUserPassword::class)->reset($account, ['password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery']))(User::query()->findOrFail($subjectId)),
    'accept' => (fn (Invitation $invitation) => fn () => app(AcceptInvitation::class)->withAccount($invitation, $actor))($companyRecord(Invitation::class)),
    'invite' => (fn (Company $company) => fn () => app(CreateInvitation::class)->handle($company, $actor, 'race-new@example.com', [CompanyRole::Employee]))(Company::query()->findOrFail($subjectId)),
    'archive', 'place', 'invite-into', 'add-position' => (function (Department $department) use ($action, $actor) {
        $own = CompanyMembership::query()->withoutGlobalScope(CompanyScope::class)->where('company_id', $department->company_id)
            ->with(['company', 'roles' => fn ($roles) => $roles->withoutGlobalScope(CompanyScope::class)])->where('user_id', $actor->id)->sole();
        app(CompanyContext::class)->enter($own);

        return match ($action) {
            'archive' => fn () => app(ChangeCatalogStatus::class)->archive($department, $actor),
            'place' => fn () => app(UpdateMembership::class)->handle($own, ['department_id' => $department->id], $actor),
            'invite-into' => fn () => app(CreateInvitation::class)->handle($own->company, $actor, 'race-new@example.com', [CompanyRole::Employee], employment: ['department_id' => $department->id]),
            'add-position' => fn () => app(SavePosition::class)->handle(new Position, ['code' => 'RACE', 'name' => 'Race', 'description' => null], $department, $actor),
        };
    })($companyRecord(Department::class)),
};

echo 'connection '.DB::scalar('SELECT CONNECTION_ID()').PHP_EOL;

try {
    $run();
    echo 'result done'.PHP_EOL;
} catch (ValidationException|AuthorizationException) {
    echo 'result refused'.PHP_EOL;
} catch (AffectedCompaniesChanged) {
    echo 'result changed'.PHP_EOL;
} catch (Throwable $exception) {
    echo 'result error '.$exception::class.' '.str_replace(["\r", "\n"], ' ', $exception->getMessage()).PHP_EOL;
}
