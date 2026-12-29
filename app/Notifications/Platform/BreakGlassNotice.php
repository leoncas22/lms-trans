<?php

namespace App\Notifications\Platform;

use App\Enums\AuditEvent;
use App\Models\BreakGlassGrant;
use App\Models\User;
use App\Queries\Organization\ActiveCompanyAdmins;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/** Tells people about a step of break-glass access. The written reason stays inside the application. */
final class BreakGlassNotice extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    private function __construct(
        public AuditEvent $event,
        public bool $isEmergency,
        public string $companyName,
        public string $url,
    ) {
        $this->onQueue('high');
    }

    /** The company's admins, or the other super admins when the company has none. */
    public static function tellCompany(BreakGlassGrant $grant, AuditEvent $event): void
    {
        $admins = app(ActiveCompanyAdmins::class)->get($grant->company_id);

        if ($admins->isNotEmpty()) {
            $url = route('company.break-glass.index', $grant->company);
            $admins->each(fn (User $admin) => $admin->notify(self::about($grant, $event, $url)->locale($admin->locale ?? $grant->company->locale)));

            return;
        }

        $superAdmins = User::query()
            ->whereKeyNot($grant->requested_by)
            ->whereHas('platformRoleAssignments', fn (Builder $assignment) => $assignment->whereNull('revoked_at'))
            ->get();

        Notifications::send($superAdmins, self::about($grant, $event, route('platform.break-glass.show', $grant)));
    }

    public static function tellRequester(BreakGlassGrant $grant, AuditEvent $event): void
    {
        $grant->requester->notify(self::about($grant, $event, route('platform.break-glass.show', $grant)));
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $key = $this->isEmergency && $this->event === AuditEvent::BreakGlassStarted
            ? 'emergency'
            : str($this->event->value)->after('.')->toString();

        return (new MailMessage)
            ->subject(__('mail.break_glass.subject', ['company' => $this->companyName]))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.break_glass.'.$key, ['company' => $this->companyName]))
            ->action(__('mail.break_glass.action'), $this->url)
            ->salutation(__('mail.salutation'));
    }

    private static function about(BreakGlassGrant $grant, AuditEvent $event, string $url): self
    {
        return new self($event, $grant->is_emergency, $grant->company->name, $url);
    }
}
