<?php

namespace App\Services\Whatsapp;

interface WhatsappSender
{
    /**
     * @param  list<string>  $variables
     */
    public function send(string $to, string $template, array $variables): void;
}
