<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sends the private logo file. The controller that calls this has checked who may see it. */
final class CompanyLogo
{
    public static function response(Company $company): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_if($company->logo_path === null || ! $disk->exists($company->logo_path), 404);

        return $disk->response($company->logo_path, 'logo.png', ['Content-Type' => 'image/png']);
    }
}
