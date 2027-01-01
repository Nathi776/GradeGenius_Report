<?php

namespace App\Notifications\Channels;

use App\Services\Whatsapp\WhatsappSender;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

final class WhatsappChannel
{
    public function __construct(private WhatsappSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable->canReceiveWhatsapp()) {
            return;
        }

        $allowed = RateLimiter::attempt("whatsapp:{$notifiable->id}", 5, fn (): bool => true, 86400);
        if (! $allowed) {
            return;
        }

        ['template' => $template, 'variables' => $variables] = $notification->toWhatsapp($notifiable);

        try {
            $this->sender->send($notifiable->whatsapp_number, $template, $variables);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
