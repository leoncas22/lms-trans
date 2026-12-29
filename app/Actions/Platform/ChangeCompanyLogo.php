<?php

namespace App\Actions\Platform;

use App\Enums\AuditEvent;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CompanyLock;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ChangeCompanyLogo
{
    private const LONGEST_SIDE = 512;

    public function __construct(private CompanyLock $lock, private AuditLogger $audit) {}

    /**
     * An uploaded file is never kept or served. A new PNG is drawn from its pixels, which leaves out anything
     * else the file contained. Without the GD extension that is impossible, so the upload is refused.
     *
     * @throws ValidationException
     */
    public function replace(Company $company, UploadedFile $file, User $actor): void
    {
        if (! extension_loaded('gd')) {
            throw ValidationException::withMessages(['logo' => __('platform.companies.logo.unavailable')]);
        }

        $path = "companies/{$company->public_id}/logo/".Str::lower((string) Str::ulid()).'.png';

        if (! Storage::disk('local')->put($path, $this->redraw($file))) {
            throw ValidationException::withMessages(['logo' => __('validation.uploaded', ['attribute' => __('validation.attributes.logo')])]);
        }

        $this->store($company, $path, $actor);
    }

    public function remove(Company $company, User $actor): void
    {
        $this->store($company, null, $actor);
    }

    private function store(Company $company, ?string $path, User $actor): void
    {
        $previous = DB::transaction(function () use ($company, $path, $actor) {
            $company = $this->lock->company($company->id);
            $previous = $company->logo_path;

            if ($previous !== $path) {
                $company->forceFill(['logo_path' => $path])->save();
                $this->audit->record(AuditEvent::CompanyLogoChanged, $actor, $company->id, $company, [
                    'logo' => ['before' => $previous === null ? null : 'set', 'after' => $path === null ? null : 'set'],
                ]);
            }

            return $previous;
        });

        if ($previous !== null && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }
    }

    /**
     * @throws ValidationException
     */
    private function redraw(UploadedFile $file): string
    {
        $source = @imagecreatefromstring($file->getContent());

        if (! $source instanceof GdImage) {
            throw ValidationException::withMessages(['logo' => __('platform.companies.logo.unreadable')]);
        }

        $scale = min(1, self::LONGEST_SIDE / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
