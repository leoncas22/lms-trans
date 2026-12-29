<?php

namespace App\Notifications\Account;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Queued, so the response time does not reveal whether the account exists. The payload is encrypted because the
 * link is a secret. The address is built during the request: the queue worker does not know the host.
 */
final class ResetPassword extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(#[\SensitiveParameter] public string $url)
    {
        $this->onQueue('high');
    }

    public static function for(User $user, #[\SensitiveParameter] string $token): self
    {
        return (new self(route('password.reset', ['token' => $token, 'email' => $user->email])))
            ->locale($user->preferredLocale() ?? app()->getLocale());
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
            ->subject(__('mail.reset.subject'))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.reset.intro'))
            ->action(__('mail.reset.action'), $this->url)
            ->line(__('mail.reset.expires', ['minutes' => config('auth.passwords.users.expire')]))
            ->line(__('mail.reset.ignore'))
            ->salutation(__('mail.salutation'));
    }
}
