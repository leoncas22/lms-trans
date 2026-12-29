<?php

namespace App\Support\Tenancy;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Invitation;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads a record again and locks it, inside a transaction, before it is changed.
 *
 * The company row is always locked first. Changes to the people of one company therefore wait for each other,
 * and everything read afterwards is current. Reading first would let two administrators remove each other,
 * because MariaDB keeps showing a transaction what it saw at its first read.
 *
 * Platform pages have no company context, so these queries name the company themselves.
 */
final class CompanyLock
{
    public function __construct(private CompanyContext $context) {}

    public function company(int $companyId): Company
    {
        if (! $this->context->isEmpty() && $this->context->idOrFail() !== $companyId) {
            throw new CrossCompanyWrite('The record belongs to another company.');
        }

        return Company::query()->whereKey($companyId)->lockForUpdate()->sole();
    }

    /**
     * Locks every company the person belongs to, always in the same order. Read the list before the
     * transaction starts, so that everything read after the locks is current.
     *
     * @param  list<int>  $companyIds
     */
    public function companies(array $companyIds): void
    {
        sort($companyIds);
        array_map($this->company(...), $companyIds);
    }

    public function membership(CompanyMembership $membership): CompanyMembership
    {
        return $this->record($membership, ['user']);
    }

    public function invitation(Invitation $invitation): Invitation
    {
        return $this->record($invitation);
    }

    /**
     * @template TRecord of CompanyMembership|Invitation
     *
     * @param  TRecord  $record
     * @param  list<string>  $with
     * @return TRecord
     */
    private function record(Model $record, array $with = []): Model
    {
        $company = $this->company($record->company_id);

        return $record->newQueryWithoutScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->with([...$with, 'roles' => fn ($roles) => $roles->withoutGlobalScope(CompanyScope::class)])
            ->lockForUpdate()
            ->findOrFail($record->id)
            ->setRelation('company', $company);
    }
}
