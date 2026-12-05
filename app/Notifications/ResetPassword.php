<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Laravel's reset notification, in the customer's language and the store's layout. */
class ResetPassword extends BaseResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('account.mail.reset_subject'))
            ->view('mail.reset-password', [
                'url' => $this->resetUrl($notifiable),
                'name' => $notifiable->name,
                'minutes' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]);
    }
}
