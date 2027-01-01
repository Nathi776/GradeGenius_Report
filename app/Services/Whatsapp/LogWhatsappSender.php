<?php

namespace App\Services\Whatsapp;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class LogWhatsappSender implements WhatsappSender
{
    public function send(string $to, string $template, array $variables): void
    {
        Log::info('WhatsApp (log driver): not actually sent', [
            'to' => Str::mask($to, '*', 3, -2),
            'template' => $template,
            'variables' => $variables,
        ]);
    }
}
