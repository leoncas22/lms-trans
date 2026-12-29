<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Support\Tenancy\CompanyContext;
use App\Support\Tenancy\CrossCompanyWrite;
use App\Support\Tenancy\MissingCompanyContext;
use App\Support\Tenancy\ReadOnlyCompanyContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::saving(function (Model $model) {
            ReadOnlyCompanyContext::throwIf(app(CompanyContext::class)->isReadOnly());

            if ($model->exists && $model->isDirty('company_id')) {
                throw new CrossCompanyWrite($model::class.' cannot move to another company.');
            }
        });

        static::creating(function (Model $model) {
            $context = app(CompanyContext::class);

            if ($context->isEmpty()) {
                MissingCompanyContext::throwIf($model->getAttribute('company_id') === null);

                return;
            }

            $model->setAttribute('company_id', $model->getAttribute('company_id') ?? $context->idOrFail());

            if ((int) $model->getAttribute('company_id') !== $context->idOrFail()) {
                throw new CrossCompanyWrite($model::class.' cannot be created for another company.');
            }
        });

        static::deleting(fn () => ReadOnlyCompanyContext::throwIf(app(CompanyContext::class)->isReadOnly()));
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
