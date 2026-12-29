<?php

namespace App\Models\Scopes;

use App\Support\Tenancy\CompanyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class CompanyScope implements Scope
{
    /** Fails closed: without a company context this throws, and never returns every company's rows. */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('company_id'), app(CompanyContext::class)->idOrFail());
    }
}
