<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegisterResetPasswordNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $resetUrl = route('password.request', ['email' => $notifiable->email]);

        return (new MailMessage)
            ->subject('Registrasi Berhasil - SiGudang')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Akun Anda berhasil didaftarkan pada Sistem SiGudang sebagai ' . ($notifiable->role ?? 'Staff') . '.')
            ->line('Email terdaftar: ' . $notifiable->email)
            ->line('Jika Anda ingin mengatur ulang atau mengganti password akun Anda, silakan klik tombol di bawah ini:')
            ->action('Reset Password', $resetUrl)
            ->line('Jika link di atas tidak berfungsi, salin URL berikut: ' . $resetUrl)
            ->salutation('Salam, Sistem SiGudang');
    }
}
