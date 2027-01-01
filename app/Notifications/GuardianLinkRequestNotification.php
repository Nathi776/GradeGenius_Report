<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\WhatsappChannel;
use Illuminate\Notifications\Notification;

class GuardianLinkRequestNotification extends Notification
{
    public function __construct(public User $student) {}

    public function via(object $notifiable): array
    {
        return ['database', WhatsappChannel::class];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'student_id' => $this->student->id,
            'student_name' => $this->student->name,
            'subject' => "{$this->student->name} asked to link to your account",
            'message' => 'Open your dashboard to confirm or decline this link request.',
            'action_url' => route('parent.home'),
        ];
    }

    /**
     * @return array{template: string, variables: list<string>}
     */
    public function toWhatsapp(object $notifiable): array
    {
        return [
            'template' => 'guardian_link_request',
            'variables' => [$this->student->name, route('parent.home')],
        ];
    }
}
