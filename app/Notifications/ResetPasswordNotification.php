<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Lewat antrean karena proses SMTP kadang lambat; halaman tidak perlu menunggu.
final class ResetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('passwords.mail_subject'))
            ->line(__('passwords.mail_intro'))
            ->action(__('passwords.mail_action'), $this->resetUrl($notifiable))
            ->line(__('passwords.mail_expire', [
                'minutes' => config('auth.passwords.users.expire'),
            ]));
    }

    // Link wajib membawa email, karena form reset membutuhkannya untuk mencocokkan token.
    private function resetUrl(User $notifiable): string
    {
        return route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
    }
}
