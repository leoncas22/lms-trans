<?php

namespace App\Notifications\Account;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Illuminate\Support\Facades\URL;

/** Goes to the new address. The link works only for someone who is signed in to the same account. */
final class ConfirmNewEmail extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    private const VALID_MINUTES = 60;

    private function __construct(#[\SensitiveParameter] public string $url, public string $name)
    {
        $this->onQueue('high');
    }

    public static function send(User $user): void
    {
        $url = URL::temporarySignedRoute('account.email.confirm', now()->addMinutes(self::VALID_MINUTES), ['hash' => self::hashFor($user)]);

        Notifications::route('mail', $user->pending_email)
            ->notify((new self($url, $user->name))->locale($user->preferredLocale() ?? app()->getLocale()));
    }

    /** Ties the link to the account and to the address that is waiting now. */
    public static function hashFor(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->pending_email, config('app.key'));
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
            ->subject(__('mail.new_email.subject'))
            ->greeting(__('mail.greeting', ['name' => $this->name]))
            ->line(__('mail.new_email.intro'))
            ->action(__('mail.new_email.action'), $this->url)
            ->line(__('mail.new_email.expires', ['minutes' => self::VALID_MINUTES]))
            ->line(__('mail.new_email.ignore'))
            ->salutation(__('mail.salutation'));
    }
}
