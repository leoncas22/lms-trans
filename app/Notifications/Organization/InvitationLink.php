<?php

namespace App\Notifications\Organization;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/** The only place where the token of an invitation is written down. The queued job is encrypted. */
final class InvitationLink extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    private function __construct(
        #[\SensitiveParameter] public string $url,
        public string $companyName,
        public CarbonInterface $expiresAt,
        public string $timezone,
    ) {
        $this->onQueue('high');
    }

    public static function send(Invitation $invitation, Company $company, #[\SensitiveParameter] string $token): void
    {
        $locale = User::query()->where('email', $invitation->email)->value('locale') ?? $company->locale;

        Notifications::route('mail', $invitation->email)->notify(
            (new self(route('invitations.open', $token), $company->name, $invitation->expires_at, $company->timezone))->locale($locale),
        );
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
        $company = ['company' => $this->companyName];
        $expiresAt = $this->expiresAt->copy()->timezone($this->timezone)->locale(app()->getLocale());

        return (new MailMessage)
            ->subject(__('mail.invitation.subject', $company))
            ->greeting(__('mail.invitation.greeting'))
            ->line(__('mail.invitation.intro', [...$company, 'app' => config('app.name')]))
            ->action(__('mail.invitation.action'), $this->url)
            ->line(__('mail.invitation.expires', ['date' => $expiresAt->isoFormat(app()->isLocale('en') ? 'D MMMM YYYY, HH:mm' : 'D MMMM YYYY, HH.mm')]))
            ->line(__('mail.invitation.ignore'))
            ->salutation(__('mail.salutation'));
    }
}
