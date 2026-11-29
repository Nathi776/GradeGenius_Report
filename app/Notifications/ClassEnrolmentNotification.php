<?php

namespace App\Notifications;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClassEnrolmentNotification extends Notification
{
    use Queueable;

    public function __construct(
        public SchoolClass $schoolClass,
        public User $teacher
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'class_id' => $this->schoolClass->id,
            'class_name' => $this->schoolClass->name,
            'class_code' => $this->schoolClass->code,
            'subject' => $this->schoolClass->subject,
            'academic_year' => $this->schoolClass->academic_year,
            'teacher_name' => $this->teacher->name,
            'message' => "You have been enrolled in {$this->schoolClass->name} ({$this->schoolClass->subject}) by {$this->teacher->name}.",
            'action_url' => route('student.report'),
        ];
    }
}
