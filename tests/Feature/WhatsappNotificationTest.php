<?php

namespace Tests\Feature;

use App\Models\TeacherMessage;
use App\Models\User;
use App\Notifications\TeacherMessageNotification;
use App\Services\Whatsapp\WhatsappSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WhatsappNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function bindSender(): object
    {
        $sender = new class implements WhatsappSender
        {
            /** @var list<array{to: string, template: string, variables: list<string>}> */
            public array $sent = [];

            public function send(string $to, string $template, array $variables): void
            {
                $this->sent[] = compact('to', 'template', 'variables');
            }
        };

        $this->app->instance(WhatsappSender::class, $sender);

        return $sender;
    }

    public function test_parent_can_opt_in_to_whatsapp_alerts(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)
            ->from(route('parent.notification-settings.edit'))
            ->put(route('parent.notification-settings.update'), [
                'whatsapp_number' => '+27821234567',
                'whatsapp_opt_in' => '1',
            ])
            ->assertRedirect(route('parent.notification-settings.edit'))
            ->assertSessionHas('status', 'WhatsApp alerts are on.');

        $parent->refresh();
        $this->assertSame('+27821234567', $parent->whatsapp_number);
        $this->assertTrue($parent->canReceiveWhatsapp());
    }

    public function test_parent_can_opt_out_of_whatsapp_alerts(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->forceFill([
            'whatsapp_number' => '+27821234567',
            'whatsapp_opt_in_at' => now(),
        ])->save();

        $this->actingAs($parent)
            ->from(route('parent.notification-settings.edit'))
            ->put(route('parent.notification-settings.update'), [
                'whatsapp_number' => '+27821234567',
            ])
            ->assertRedirect(route('parent.notification-settings.edit'))
            ->assertSessionHas('status', 'WhatsApp alerts are off.');

        $parent->refresh();
        $this->assertNull($parent->whatsapp_number);
        $this->assertNull($parent->whatsapp_opt_in_at);
    }

    public function test_parent_must_enter_a_valid_international_whatsapp_number_when_opted_in(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)
            ->from(route('parent.notification-settings.edit'))
            ->put(route('parent.notification-settings.update'), [
                'whatsapp_number' => '0821234567',
                'whatsapp_opt_in' => '1',
            ])
            ->assertRedirect(route('parent.notification-settings.edit'))
            ->assertSessionHasErrors('whatsapp_number');

        $parent->refresh();
        $this->assertNull($parent->whatsapp_number);
        $this->assertNull($parent->whatsapp_opt_in_at);
    }

    public function test_link_request_sends_a_whatsapp_to_an_opted_in_parent(): void
    {
        $sender = $this->bindSender();
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->forceFill([
            'whatsapp_number' => '+27821234567',
            'whatsapp_opt_in_at' => now(),
        ])->save();
        $student = User::factory()->create(['role' => 'student', 'name' => 'Zanele S']);

        $this->actingAs($student)
            ->post(route('student.guardians.store'), ['parent_email' => $parent->email])
            ->assertRedirect();

        $this->assertDatabaseHas('parent_student_links', [
            'parent_id' => $parent->id,
            'student_id' => $student->id,
            'status' => 'pending',
        ]);
        $this->assertCount(1, $sender->sent);
        $this->assertSame('guardian_link_request', $sender->sent[0]['template']);
        $this->assertSame('+27821234567', $sender->sent[0]['to']);
    }

    public function test_link_request_does_not_send_whatsapp_without_opt_in(): void
    {
        $sender = $this->bindSender();
        $parent = User::factory()->create(['role' => 'parent']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->post(route('student.guardians.store'), ['parent_email' => $parent->email])
            ->assertRedirect();

        $this->assertCount(0, $sender->sent);
    }

    public function test_teacher_message_sends_a_whatsapp_without_mark_or_message_text(): void
    {
        $sender = $this->bindSender();
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Mrs Naidoo']);
        $student = User::factory()->create(['role' => 'student', 'name' => 'Nathi Khumalo']);
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->forceFill([
            'whatsapp_number' => '+27821234567',
            'whatsapp_opt_in_at' => now(),
        ])->save();
        $message = TeacherMessage::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'parent_id' => $parent->id,
            'type' => TeacherMessage::TYPE_CONCERN,
            'subject' => 'Academic Concern',
            'body' => 'Secret mark text that must not appear in WhatsApp.',
        ]);
        RateLimiter::clear("whatsapp:{$parent->id}");

        $parent->notify(new TeacherMessageNotification($message));

        $this->assertCount(1, $sender->sent);
        $this->assertSame('teacher_message', $sender->sent[0]['template']);
        $this->assertSame(['Mrs Naidoo', 'Nathi', route('parent.messages.show', $message->id)], $sender->sent[0]['variables']);
        $this->assertNotContains('Secret mark text', $sender->sent[0]['variables']);
    }
}
