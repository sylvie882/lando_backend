<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $frontendUrl = rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'https://hypermarket.co.ke')), '/');
        $resetUrl = $frontendUrl . '/auth/reset-password/' . $this->token
            . '?email=' . urlencode((string) $notifiable->getEmailForPasswordReset());

        return (new MailMessage)
            ->subject('Reset your Lando Hypermarket password')
            ->greeting('Hello ' . ($notifiable->name ?: 'there') . ',')
            ->line('We received a request to reset the password for your Lando Hypermarket account.')
            ->action('Reset Password', $resetUrl)
            ->line('This link expires in 60 minutes and can only be used once.')
            ->line('If you did not request a password reset, you can safely ignore this email.');
    }
}
