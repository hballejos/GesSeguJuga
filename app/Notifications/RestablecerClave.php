<?php

namespace App\Notifications;

use App\Support\Marca;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email con el link para elegir una contraseña nueva (en castellano). */
class RestablecerClave extends Notification
{
    public function __construct(private string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutos = (int) config('auth.passwords.users.expire', 60);
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Elegí una contraseña nueva – '.Marca::nombreClub())
            ->greeting('Hola '.$notifiable->name.',')
            ->line('Pediste restablecer tu contraseña de '.Marca::SISTEMA.' ('.Marca::nombreClub().').')
            ->action('Elegir una contraseña nueva', $url)
            ->line("El link vence en {$minutos} minutos y se puede usar una sola vez.")
            ->line('Si no lo pediste vos, ignorá este correo: tu contraseña no cambia.')
            ->salutation('Saludos, '.Marca::nombreClub());
    }
}
