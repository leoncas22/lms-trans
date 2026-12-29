<?php

namespace App\Notifications\Platform;

use App\Models\Company;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Illuminate\Support\Str;

/**
 * Tells a company that its last active administrator was locked. Nobody there can act any more, so it goes to
 * the company's own address. It names neither the person, the reason nor any other company.
 */
final class AdministratorLockedNotice extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    private function __construct(public string $companyName)
    {
        $this->onQueue('high');
    }

    /** The company's address, unless it is the mailbox of the account that is being locked. */
    public static function addressFor(Company $company, User $locked): ?string
    {
        $own = array_map(Str::lower(...), array_filter([$locked->email, $locked->pending_email]));

        return $company->email === null || in_array(Str::lower($company->email), $own, true) ? null : $company->email;
    }

    public static function send(Company $company, User $locked): bool
    {
        $address = self::addressFor($company, $locked);

        if ($address === null) {
            return false;
        }

        Notifications::route('mail', $address)->notify((new self($company->name))->locale($company->locale));

        return true;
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

        return (new MailMessage)
            ->subject(__('mail.administrator_locked.subject', $company))
            ->greeting(__('mail.administrator_locked.greeting'))
            ->line(__('mail.administrator_locked.intro', [...$company, 'app' => config('app.name')]))
            ->line(__('mail.administrator_locked.effect'))
            ->line(__('mail.administrator_locked.next'))
            ->salutation(__('mail.salutation'));
    }
}
