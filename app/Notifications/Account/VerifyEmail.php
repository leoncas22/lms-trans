<?php

namespace App\Notifications\Account;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

final class VerifyEmail extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    private const VALID_MINUTES = 60;

    public function __construct(#[\SensitiveParameter] public string $url)
    {
        $this->onQueue('high');
    }

    public static function for(User $user): self
    {
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(self::VALID_MINUTES), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        return (new self($url))->locale($user->preferredLocale() ?? app()->getLocale());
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
        return (new MailMessage)
            ->subject(__('mail.verify.subject'))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.verify.intro'))
            ->action(__('mail.verify.action'), $this->url)
            ->line(__('mail.verify.expires', ['minutes' => self::VALID_MINUTES]))
            ->line(__('mail.verify.ignore'))
            ->salutation(__('mail.salutation'));
    }
}
