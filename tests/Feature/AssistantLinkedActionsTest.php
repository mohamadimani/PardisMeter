<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Models\AssistantConversation;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Add client Rezaei, a project for him and a reminder for that project" in
 * one message: the items reference each other by ref and are linked on
 * confirm.
 */
class AssistantLinkedActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'k', 'services.openai.base_url' => 'https://api.openai.test/v1']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));

        $day = now('Asia/Tehran')->addDay()->format('Y-m-d');
        $call = fn ($name, $args) => ['id' => uniqid(), 'type' => 'function', 'function' => ['name' => $name, 'arguments' => json_encode($args)]];
        Http::fake(['api.openai.test/*' => Http::response(['choices' => [['message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [
            $call('create_client', ['name' => 'آقای رضایی', 'status' => 'lead', 'ref' => 'رضایی']),
            $call('create_work_project', ['title' => 'سایت رضایی', 'status' => 'planning', 'progress' => 0, 'paid_amount' => 0, 'ref' => 'سایت', 'client_ref' => 'رضایی']),
            $call('create_work_reminder', ['title' => 'پیگیری پیش‌پرداخت', 'remind_at' => "$day 10:00", 'project_ref' => 'سایت']),
        ]]]]])]);
    }

    protected function pendingIds(): array
    {
        return AssistantConversation::firstOrFail()->messages()->orderBy('id')->get()
            ->filter(fn ($m) => data_get($m->metadata, 'pending_action.status') === 'pending')->pluck('id')->all();
    }

    public function test_confirm_all_links_the_new_items(): void
    {
        $page = Livewire::test(AssistantChat::class)->set('message', 'x')->call('sendMessage')->call('generateReply');
        $this->assertCount(3, $this->pendingIds());
        $page->assertSee('رضایی (جدید');

        $page->call('confirmAllPending');

        $client = Client::firstOrFail();
        $project = WorkProject::firstOrFail();
        $reminder = WorkReminder::firstOrFail();
        $this->assertSame($client->id, $project->client_id);
        $this->assertSame($project->id, $reminder->work_project_id);
        $this->assertSame($client->id, $reminder->client_id); // inherited from the project
    }

    public function test_confirming_only_the_reminder_saves_its_project_and_client_first(): void
    {
        $page = Livewire::test(AssistantChat::class)->set('message', 'x')->call('sendMessage')->call('generateReply');
        [, , $reminderPreview] = $this->pendingIds();

        $page->call('confirmPendingAction', $reminderPreview);

        $this->assertSame(1, Client::count());
        $this->assertSame(Client::first()->id, WorkProject::firstOrFail()->client_id);
        $this->assertSame(WorkProject::first()->id, WorkReminder::firstOrFail()->work_project_id);
        $this->assertSame([], $this->pendingIds());
    }

    public function test_a_cancelled_dependency_blocks_the_dependent_item(): void
    {
        $page = Livewire::test(AssistantChat::class)->set('message', 'x')->call('sendMessage')->call('generateReply');
        [$clientPreview, $projectPreview] = $this->pendingIds();

        $page->call('cancelPendingAction', $clientPreview)
            ->call('confirmPendingAction', $projectPreview)
            ->assertNotified();

        $this->assertSame(0, WorkProject::count());
    }

    public function test_refs_to_existing_or_unknown_records_are_handled_without_errors(): void
    {
        $hamed = Client::create(["name" => "حامد تقوی", "status" => "active"]);
        $shop = WorkProject::create(["title" => "فروشگاه ایرانسل", "status" => "active", "progress" => 0, "paid_amount" => 0]);
        $conversation = AssistantConversation::create(["user_id" => auth()->id(), "title" => "x"]);
        $page = Livewire::test(AssistantChat::class)->set("conversationId", $conversation->id);
        $invoke = fn ($name, $args) => (new \ReflectionMethod($page->instance(), "storePendingAction"))
            ->invoke($page->instance(), $conversation, ["function" => ["name" => $name, "arguments" => json_encode($args)]]);
        $day = now("Asia/Tehran")->addDay()->format("Y-m-d");

        // Existing client and project named instead of id.
        $invoke("create_work_reminder", ["title" => "پیگیری", "remind_at" => "$day 10:00", "client_ref" => "حامد تقوی", "project_ref" => "فروشگاه ایرانسل"]);
        // A client nobody has recorded yet.
        $invoke("create_work_task", ["title" => "تماس", "priority" => "normal", "client_ref" => "خانم احمدی"]);
        // An edit with nothing to change: no preview at all.
        $invoke("update_work_reminder", ["reminder_id" => 999999]);

        $page->call("confirmAllPending");

        $reminder = WorkReminder::firstOrFail();
        $this->assertSame($hamed->id, $reminder->client_id);
        $this->assertSame($shop->id, $reminder->work_project_id);
        $this->assertSame("خانم احمدی", \App\Models\WorkTask::firstOrFail()->client->name);
    }

    public function test_reminder_can_be_marked_done_from_chat(): void
    {
        $reminder = WorkReminder::create(["title" => "زنگ", "remind_at" => now()->addDay()]);
        $conversation = AssistantConversation::create(["user_id" => auth()->id(), "title" => "x"]);
        $page = Livewire::test(AssistantChat::class)->set("conversationId", $conversation->id);
        (new \ReflectionMethod($page->instance(), "storePendingAction"))->invoke($page->instance(), $conversation,
            ["function" => ["name" => "update_work_reminder", "arguments" => json_encode(["reminder_id" => $reminder->id, "completed" => true])]]);

        $page->call("confirmAllPending");

        $this->assertNotNull($reminder->fresh()->completed_at);
    }
}
