<?php

namespace Tests\Feature\Localization;

use App\Actions\Organization\SyncMembershipRoles;
use App\Enums\AuditEvent;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Department;
use App\Models\Invitation;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\Concerns\CreatesIdentities;
use Tests\TestCase;

class InterfaceLanguageTest extends TestCase
{
    use CreatesIdentities, DatabaseTransactions;

    /**
     * @return array<string, string>
     */
    private function texts(string $locale): array
    {
        $texts = [];
        foreach (File::files(lang_path($locale)) as $file) {
            $texts += Arr::dot([$file->getFilenameWithoutExtension() => require $file->getPathname()]);
        }
        foreach (json_decode(File::get(lang_path("{$locale}.json")), true, flags: JSON_THROW_ON_ERROR) as $key => $text) {
            $texts['json:'.$key] = $text;
        }
        ksort($texts);

        return $texts;
    }

    public function test_both_languages_have_the_same_keys_and_placeholders(): void
    {
        $id = $this->texts('id');
        $en = $this->texts('en');
        $this->assertSame(array_keys($en), array_keys($id));

        foreach ($en as $key => $text) {
            $this->assertNotSame('', trim((string) $id[$key]), $key);
            $placeholders = fn (string $value) => collect(preg_match_all('/:([a-z_]+)/i', $value, $m) ? $m[1] : [])->map(strtolower(...))->unique()->sort()->values()->all();
            $this->assertSame($placeholders((string) $text), $placeholders((string) $id[$key]), $key);
        }
    }

    public function test_every_key_used_in_the_code_exists(): void
    {
        $texts = $this->texts('id');
        $missing = [];

        foreach ([...File::allFiles(app_path()), ...File::allFiles(resource_path('views'))] as $file) {
            preg_match_all("/(?:__|trans_choice)\('([a-z_-]+\.[A-Za-z0-9_.-]*[A-Za-z0-9_])'\s*[,)]/", $file->getContents(), $matches);
            foreach ($matches[1] as $key) {
                if (! array_key_exists($key, $texts) && ! collect($texts)->keys()->contains(fn (string $known) => str_starts_with($known, $key.'.'))) {
                    $missing[] = $file->getFilename().': '.$key;
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_every_audit_event_has_a_label(): void
    {
        foreach (['id', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach (AuditEvent::cases() as $event) {
                $this->assertNotSame($event->value, $event->label());
            }
        }
    }

    public function test_indonesian_is_the_default_and_the_choice_is_remembered(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('lang="id"', false);

        $this->from(route('login'))->post(route('language.update'), ['locale' => 'en'])->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('lang="en"', false);

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('language.update'), ['locale' => 'en']);
        $this->assertSame('en', $user->fresh()->locale);

        $this->post(route('language.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_the_message_after_switching_uses_the_language_of_the_next_page(): void
    {
        $company = Company::factory()->create(['locale' => 'en']);
        $member = $this->member($company);

        $this->actingAs($member->user)->post(route('companies.select', $company))
            ->assertSessionHas('status', __('companies.switched', ['company' => $company->name], 'en'));
    }

    public function test_the_company_language_applies_when_the_person_has_not_chosen_one(): void
    {
        $company = Company::factory()->create(['locale' => 'en']);
        $member = $this->member($company);

        $this->workIn($member)->get(route('company.home', $company))->assertSee('lang="en"', false);

        $member->user->forceFill(['locale' => 'id'])->save();
        $this->get(route('company.home', $company))->assertSee('lang="id"', false);
    }

    public function test_pages_show_no_translation_keys_in_either_language(): void
    {
        $admin = $this->member($this->company(), CompanyRole::cases());
        $superAdmin = $this->superAdmin();
        $company = $admin->company;
        $colleague = $this->member($company);
        $department = Department::factory()->for($company)->create();
        $position = Position::factory()->for($company)->archived()->create();
        foreach (['open-token' => null, 'expired-token' => 'expired', 'revoked-token' => 'revoked'] as $token => $state) {
            $invitation = Invitation::factory()->for($company)->withRoles(CompanyRole::Employee)->withToken($token);
            ($state === null ? $invitation : $invitation->{$state}())->create();
        }
        $this->enterContext($admin);
        app(SyncMembershipRoles::class)->handle($colleague, [CompanyRole::Trainer], $admin->user);
        $this->app->forgetScopedInstances();

        foreach (['id', 'en'] as $locale) {
            $this->app['auth']->forgetGuards();
            $this->flushSession();
            $this->withSession(['locale' => $locale]);
            foreach (['login', 'password.request', 'session.expired'] as $route) {
                $this->assertTranslated(route($route));
            }
            $this->assertTranslated(route('password.reset', ['token' => 'x', 'email' => 'alex@example.com']));

            $companyPages = [
                route('company.members.show', [$company, $colleague]), route('company.members.edit', [$company, $colleague]), route('company.members.roles.edit', [$company, $colleague]),
                route('company.invitations.index', $company), route('company.invitations.create', $company),
                route('company.departments.index', $company), route('company.departments.create', $company), route('company.departments.edit', [$company, $department]),
                route('company.positions.index', $company), route('company.positions.create', $company), route('company.positions.edit', [$company, $position]),
                route('company.audit.index', $company), route('company.audit.index', [$company, 'q' => 'nothing-like-this']),
            ];
            foreach (['open-token', 'expired-token', 'revoked-token', 'unknown-token'] as $token) {
                $this->get(route('invitations.open', $token));
                $this->assertTranslated(route('invitation.show'));
            }

            $admin->user->forceFill(['locale' => $locale])->save();
            $superAdmin->forceFill(['locale' => $locale])->save();
            $this->workIn($admin)->confirmPassword();
            foreach ([route('account.security'), route('account.profile'), route('companies.index'), route('invitation.show'), ...$companyPages, route('company.home', $admin->company), route('company.members.index', $admin->company), route('company.members.show', [$admin->company, $admin]), route('company.break-glass.index', $admin->company), route('password.confirm')] as $url) {
                $this->assertTranslated($url);
            }

            $this->actingAs($superAdmin);
            foreach (['platform.home', 'platform.accounts', 'platform.break-glass.index', 'platform.break-glass.create'] as $route) {
                $this->assertTranslated(route($route));
            }
            foreach (['platform.companies.index', 'platform.companies.create'] as $route) {
                $this->assertTranslated(route($route));
            }
            $this->confirmPassword();
            foreach (['platform.companies.show', 'platform.companies.edit', 'platform.companies.administrators.index'] as $route) {
                $this->assertTranslated(route($route, $company));
            }
        }
    }

    private function assertTranslated(string $url): void
    {
        $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $this->get($url)->assertOk()->getContent()));

        $this->assertDoesNotMatchRegularExpression('/(?<!\/)\b(auth|passwords|validation|account|companies|platform|common|errors|audit|mail|invitations)\.[a-z_]+(\.[a-z_]+)*\b/', $text, $url);
    }
}
