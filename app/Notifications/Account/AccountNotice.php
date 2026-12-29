<?php

namespace App\Notifications\Account;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/** Tells a person that their account changed, so they notice when someone else did it. */
final class AccountNotice extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    private function __construct(public string $change, public string $name)
    {
        $this->onQueue('high');
    }

    /** With an address, the message goes there and not to the current address of the account. */
    public static function send(User $user, string $change, ?string $address = null): void
    {
        $notice = (new self($change, $user->name))->locale($user->preferredLocale() ?? app()->getLocale());

        $address === null ? $user->notify($notice) : Notifications::route('mail', $address)->notify($notice);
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
            ->subject(__('mail.account_notice.'.$this->change.'.subject'))
            ->greeting(__('mail.greeting', ['name' => $this->name]))
            ->line(__('mail.account_notice.'.$this->change.'.intro'))
            ->line(__('mail.account_notice.unexpected'))
            ->salutation(__('mail.salutation'));
    }
}
