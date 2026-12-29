<?php

namespace Tests\Feature\Platform;

use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\Company;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

/** Tests that draw images need the GD extension: see database/setup/php/gd.ini. */
class CompanyLogoTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->company = $this->company();
    }

    private function upload(UploadedFile $file)
    {
        return $this->actingAs($this->superAdmin())->post(route('platform.companies.logo.store', $this->company), ['logo' => $file]);
    }

    #[RequiresPhpExtension('gd')]
    public function test_a_logo_is_redrawn_stored_privately_and_shown_to_members_only(): void
    {
        $image = UploadedFile::fake()->image('logo.jpg', 1200, 600);
        file_put_contents($image->getPathname(), '<?php echo "hidden"; ?>', FILE_APPEND);
        $this->upload($image)->assertSessionHasNoErrors();

        $path = $this->company->fresh()->logo_path;
        $this->assertStringStartsWith("companies/{$this->company->public_id}/logo/", $path);
        $stored = Storage::disk('local')->get($path);
        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertSame([512, 256, IMAGETYPE_PNG], array_slice(getimagesizefromstring($stored), 0, 3));
        $this->get(route('platform.companies.logo', $this->company))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->workIn($this->member($this->company))->get(route('company.logo', $this->company))->assertOk();
        $this->workIn($this->member($this->company('PT Contoh B')))->get(route('company.logo', $this->company))->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::CompanyLogoChanged->value, 'company_id' => $this->company->id]);
    }

    #[RequiresPhpExtension('gd')]
    public function test_a_new_logo_replaces_the_old_file_and_removing_deletes_it(): void
    {
        $this->upload(UploadedFile::fake()->image('a.png', 100, 100));
        $first = $this->company->fresh()->logo_path;
        $this->upload(UploadedFile::fake()->image('b.png', 100, 100));
        $second = $this->company->fresh()->logo_path;

        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
        $this->delete(route('platform.companies.logo.destroy', $this->company))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($second);
        $this->assertNull($this->company->fresh()->logo_path);
        $this->get(route('platform.companies.logo', $this->company))->assertNotFound();
    }

    #[RequiresPhpExtension('gd')]
    public function test_a_damaged_image_is_refused(): void
    {
        $image = UploadedFile::fake()->image('logo.png', 100, 100);
        file_put_contents($image->getPathname(), substr(file_get_contents($image->getPathname()), 0, 40));

        $this->upload($image)->assertSessionHasErrors('logo');

        $this->assertNull($this->company->fresh()->logo_path);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unsafeFiles(): array
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return [
            'a script' => ['logo.php', '<?php echo 1;'],
            'a script named as an image' => ['logo.png', '<?php echo 1;'],
            'an image named as a script' => ['logo.php', $png],
            'an SVG, which can contain scripts' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><script>alert(1)</script></svg>'],
            'an image that is too small' => ['logo.png', $png],
            'an image that claims a huge size' => ['logo.png', substr_replace($png, pack('NN', 30000, 30000), 16, 8)],
            'a file over the limit' => ['logo.png', $png.str_repeat('0', 2049 * 1024)],
        ];
    }

    #[DataProvider('unsafeFiles')]
    public function test_an_unsafe_file_is_refused(string $name, string $content): void
    {
        $this->upload(UploadedFile::fake()->createWithContent($name, $content))->assertSessionHasErrors('logo');

        $this->assertNull($this->company->fresh()->logo_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_a_super_admin_changes_a_logo(): void
    {
        $this->workIn($this->member($this->company, CompanyRole::CompanyAdmin))->confirmPassword();

        $this->post(route('platform.companies.logo.store', $this->company), [])->assertNotFound();
        $this->delete(route('platform.companies.logo.destroy', $this->company))->assertNotFound();
        $this->get(route('platform.companies.logo', $this->company))->assertNotFound();
    }

    public function test_a_company_without_a_logo_has_no_file_to_show(): void
    {
        $this->workIn($this->member($this->company))->get(route('company.logo', $this->company))->assertNotFound();
    }
}
