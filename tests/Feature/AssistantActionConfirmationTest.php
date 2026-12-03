<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Models\AssistantConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionClass;
use Tests\TestCase;

class AssistantActionConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_is_saved_only_after_confirmation_and_uses_the_authenticated_creator(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
        $this->actingAs($user);
        $conversation = AssistantConversation::query()->create([
            'user_id' => $user->id,
            'title' => 'گفتگوی آزمایشی',
        ]);

        $component = Livewire::test(AssistantChat::class)->set('conversationId', $conversation->id);
        $this->prepareAction($component->instance(), $conversation, 'create_work_task', [
            'title' => 'ارسال نسخه اولیه به مشتری',
            'priority' => 'high',
        ]);

        $this->assertDatabaseCount('work_tasks', 0);
        $proposal = $conversation->messages()->where('role', 'assistant')->latest('id')->firstOrFail();
        $this->assertSame('pending', data_get($proposal->metadata, 'pending_action.status'));
        $this->assertStringContainsString('آیا این اطلاعات را تأیید می‌کنی؟', $proposal->content);

        $component->call('confirmPendingAction', $proposal->id);

        $this->assertDatabaseHas('work_tasks', [
            'title' => 'ارسال نسخه اولیه به مشتری',
            'priority' => 'high',
            'status' => 'todo',
            'created_by' => $user->id,
        ]);
        $proposal->refresh();
        $this->assertSame('confirmed', data_get($proposal->metadata, 'pending_action.status'));
        $this->assertNotNull(data_get($proposal->metadata, 'pending_action.record_id'));
        $this->assertDatabaseCount('work_tasks', 1);

        // Replaying the same confirmation must not create a duplicate.
        $component->call('confirmPendingAction', $proposal->id);
        $this->assertDatabaseCount('work_tasks', 1);
    }

    public function test_reminder_is_saved_only_after_confirmation_and_uses_the_authenticated_creator(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
        $this->actingAs($user);
        $conversation = AssistantConversation::query()->create([
            'user_id' => $user->id,
            'title' => 'گفتگوی آزمایشی',
        ]);

        $component = Livewire::test(AssistantChat::class)->set('conversationId', $conversation->id);
        $this->prepareAction($component->instance(), $conversation, 'create_work_reminder', [
            'title' => 'پیگیری پاسخ مشتری',
            'remind_at' => now()->addDay()->toIso8601String(),
        ]);

        $this->assertDatabaseCount('work_reminders', 0);
        $proposal = $conversation->messages()->where('role', 'assistant')->latest('id')->firstOrFail();
        $this->assertSame('pending', data_get($proposal->metadata, 'pending_action.status'));

        $component->call('confirmPendingAction', $proposal->id);

        $this->assertDatabaseHas('work_reminders', [
            'title' => 'پیگیری پاسخ مشتری',
            'created_by' => $user->id,
        ]);
        $proposal->refresh();
        $this->assertSame('confirmed', data_get($proposal->metadata, 'pending_action.status'));
        $this->assertDatabaseCount('work_reminders', 1);
    }

    public function test_cancelled_proposal_cannot_be_confirmed_later(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
        $this->actingAs($user);
        $conversation = AssistantConversation::query()->create([
            'user_id' => $user->id,
            'title' => 'گفتگوی آزمایشی',
        ]);

        $component = Livewire::test(AssistantChat::class)->set('conversationId', $conversation->id);
        $this->prepareAction($component->instance(), $conversation, 'create_work_task', [
            'title' => 'تماس با تأمین‌کننده',
            'priority' => 'normal',
        ]);

        $proposal = $conversation->messages()->where('role', 'assistant')->latest('id')->firstOrFail();
        $component->call('cancelPendingAction', $proposal->id);

        $proposal->refresh();
        $this->assertSame('cancelled', data_get($proposal->metadata, 'pending_action.status'));
        $this->assertDatabaseCount('work_tasks', 0);

        $component->call('confirmPendingAction', $proposal->id);
        $this->assertDatabaseCount('work_tasks', 0);
    }

    public function test_invalid_task_arguments_do_not_create_a_pending_action_or_a_task(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
        $this->actingAs($user);
        $conversation = AssistantConversation::query()->create([
            'user_id' => $user->id,
            'title' => 'گفتگوی آزمایشی',
        ]);

        $component = Livewire::test(AssistantChat::class)->set('conversationId', $conversation->id);
        $this->prepareAction($component->instance(), $conversation, 'create_work_task', [
            'title' => 'وظیفه با اولویت نامعتبر',
            'priority' => 'critical',
        ]);

        $reply = $conversation->messages()->where('role', 'assistant')->latest('id')->firstOrFail();
        $this->assertNull(data_get($reply->metadata, 'pending_action'));
        $this->assertStringContainsString('نیاز به اصلاح', $reply->content);
        $this->assertDatabaseCount('work_tasks', 0);
    }

    private function prepareAction(AssistantChat $component, AssistantConversation $conversation, string $name, array $payload): void
    {
        $method = (new ReflectionClass(AssistantChat::class))->getMethod('storePendingAction');
        $method->invoke($component, $conversation, [
            'function' => [
                'name' => $name,
                'arguments' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ],
        ]);
    }
}
