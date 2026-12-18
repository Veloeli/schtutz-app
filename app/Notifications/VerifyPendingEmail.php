<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class VerifyPendingEmail extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $userId,
        private readonly string $name,
        private readonly string $oldEmail,
        private readonly string $newEmail,
        private readonly string $changeToken
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'profile.email.verify',
            now()->addMinutes(60),
            [
                'id' => $this->userId,
                'hash' => sha1($this->newEmail),
                'change' => $this->changeToken,
            ]
        );

        return (new MailMessage)
            ->subject('Schtutz - Confirm Your New Email Address')
            ->greeting("Hello {$this->name},")
            ->line('You requested to change the email address associated with your Schtutz account.')
            ->line("Current email: {$this->oldEmail}")
            ->line("New email: {$this->newEmail}")
            ->line('Please confirm your new email address by clicking the button below.')
            ->action('Confirm Email Address', $url)
            ->line('This confirmation link will expire in 60 minutes.')
            ->line('If you did not request this change, please sign in to your Schtutz account and cancel the pending email change.')
            ->salutation('Regards, Schtutz');
    }
}