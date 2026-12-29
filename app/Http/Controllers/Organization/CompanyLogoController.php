<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Support\CompanyLogo;
use App\Support\Tenancy\CompanyContext;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Every member sees the logo of the company they work in. SetCompanyContext has proved the membership. */
class CompanyLogoController extends Controller
{
    public function __invoke(CompanyContext $context): StreamedResponse
    {
        return CompanyLogo::response($context->company());
    }
}
