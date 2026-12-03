<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Filament\Pages\WorkCalendar;
use App\Filament\Pages\WorkManagerDashboard;
use App\Filament\Pages\WorkReports;
use App\Models\AssistantConversation;
use App\Models\User;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use App\Support\JalaliDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regressions found in the 2026-11-11 review of the work manager / assistant.
 */
class WorkManagerReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'test-key', 'services.openai.base_url' => 'https://api.openai.test/v1']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_every_work_page_renders(): void
    {
        WorkTask::create(['title' => 'T', 'status' => 'todo', 'priority' => 'normal', 'due_at' => now()->addHour()]);
        WorkReminder::create(['title' => 'R', 'remind_at' => now()->addHour()]);

        // The dashboard view had a "\\App\\..." call that threw a ParseError.
        Livewire::test(WorkManagerDashboard::class)->assertOk()->assertSee('R');
        Livewire::test(WorkCalendar::class)->assertOk();
        Livewire::test(WorkReports::class)->assertOk();
        Livewire::test(AssistantChat::class)->assertOk();
    }

    public function test_dashboard_today_is_the_tehran_day(): void
    {
        // 22:00 Tehran = 18:30 UTC on the 11th.
        Carbon::setTestNow(Carbon::parse('2026-11-11 22:00', 'Asia/Tehran'));
        // 01:00 Tehran on the 12th is still the 11th in UTC.
        WorkTask::create(['title' => 'Tomorrow early', 'status' => 'todo', 'priority' => 'normal', 'due_at' => Carbon::parse('2026-11-12 01:00', 'Asia/Tehran')->utc()]);
        WorkTask::create(['title' => 'Tonight', 'status' => 'todo', 'priority' => 'normal', 'due_at' => Carbon::parse('2026-11-11 23:30', 'Asia/Tehran')->utc()]);

        $today = Livewire::test(WorkManagerDashboard::class)->viewData('todayTasks')->pluck('title')->all();

        $this->assertSame(['Tonight'], $today);
    }

    public function test_this_month_is_the_jalali_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-11 12:00', 'Asia/Tehran')); // 20 Aban 1405

        // 1 Aban 1405 = 2026-10-23, 30 Aban = 2026-11-21.
        $this->assertSame(['2026-10-23', '2026-11-21'], JalaliDate::currentMonthRange());
    }

    public function test_full_chat_round_trip_with_a_tool_call_creates_a_preview_in_tehran_time(): void
    {
        Http::fake(['api.openai.test/*' => Http::response(['choices' => [['message' => [
            'role' => 'assistant',
            'content' => null,
            'tool_calls' => [[
                'id' => 'call_1', 'type' => 'function',
                'function' => ['name' => 'create_work_reminder', 'arguments' => json_encode([
                    'title' => 'تماس با مشتری',
                    'remind_at' => now()->addDay()->setTimezone('Asia/Tehran')->setTime(17, 0)->toIso8601String(),
                ])],
            ]],
        ]]]])]);

        $component = Livewire::test(AssistantChat::class)
            ->set('message', 'فردا ساعت ۵ عصر یادم بنداز به مشتری زنگ بزنم')
            ->call('sendMessage')
            ->assertSet('thinking', true)
            ->call('generateReply')
            ->assertSet('thinking', false);

        $preview = AssistantConversation::firstOrFail()->messages()->where('role', 'assistant')->latest('id')->firstOrFail();
        $this->assertSame('pending', data_get($preview->metadata, 'pending_action.status'));
        $this->assertStringContainsString('۱۷:۰۰', $preview->content);
        $this->assertDatabaseCount('work_reminders', 0);

        // The prompt tells the model the Tehran time, not UTC.
        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'], '+03:30'));

        $component->call('confirmPendingAction', $preview->id);
        $reminder = WorkReminder::firstOrFail();
        $this->assertSame('13:30', $reminder->remind_at->utc()->format('H:i'));
    }

    public function test_out_of_credit_error_is_explained(): void
    {
        Http::fake(['api.openai.test/*' => Http::response(['error' => [
            'message' => 'You exceeded your current quota', 'type' => 'insufficient_quota', 'code' => 'insufficient_quota',
        ]], 429)]);

        Livewire::test(AssistantChat::class)->set('message', 'سلام')->call('sendMessage')->call('generateReply');

        $answer = AssistantConversation::firstOrFail()->messages()->where('role', 'assistant')->latest('id')->firstOrFail();
        $this->assertStringContainsString('اعتبار حساب سرویس هوش مصنوعی تمام شده', $answer->content);
    }

    public function test_confirming_an_expired_reminder_explains_instead_of_failing_silently(): void
    {
        $conversation = AssistantConversation::create(['user_id' => auth()->id(), 'title' => 'x']);
        $message = $conversation->messages()->create([
            'role' => 'assistant', 'content' => 'preview',
            'metadata' => ['pending_action' => ['type' => 'reminder', 'status' => 'pending', 'payload' => [
                'title' => 'Past', 'remind_at' => now()->subHour()->toIso8601String(),
            ]]],
        ]);

        Livewire::test(AssistantChat::class)
            ->set('conversationId', $conversation->id)
            ->call('confirmPendingAction', $message->id)
            ->assertHasNoErrors()
            ->assertNotified();

        $this->assertDatabaseCount('work_reminders', 0);
        $this->assertSame('pending', data_get($message->fresh()->metadata, 'pending_action.status'));
    }
    public function test_reminder_time_is_the_clock_the_user_said_even_if_the_model_adds_a_wrong_offset(): void
    {
        $day = now("Asia/Tehran")->addDay()->format("Y-m-d");
        foreach (["$day 10:00", "{$day}T10:00:00+03:30", "{$day}T10:00:00Z", "{$day}T10:00:00+00:00"] as $sent) {
            $this->assertSame("10:00", AssistantChat::tehranWallClockToUtc($sent)->setTimezone("Asia/Tehran")->format("H:i"), $sent);
        }
        $this->assertNull(AssistantChat::tehranWallClockToUtc("فردا"));
    }

    public function test_project_dates_in_jalali_or_empty_are_accepted(): void
    {
        $this->assertSame("2026-11-16", AssistantChat::normalizeCalendarDate("۱۴۰۵/۰۸/۲۵"));
        $this->assertSame("2026-11-16", AssistantChat::normalizeCalendarDate("1405-08-25"));
        $this->assertSame("2026-11-16", AssistantChat::normalizeCalendarDate("2026-11-16T00:00:00Z"));
        $this->assertNull(AssistantChat::normalizeCalendarDate(""));
        $this->assertSame("next week", AssistantChat::normalizeCalendarDate("next week"));

        $conversation = AssistantConversation::create(["user_id" => auth()->id(), "title" => "x"]);
        $page = Livewire::test(AssistantChat::class)->set("conversationId", $conversation->id)->instance();
        $method = new \ReflectionMethod($page, "storePendingAction");
        $method->invoke($page, $conversation, ["function" => ["name" => "create_work_project", "arguments" => json_encode([
            "title" => "سایت شاه‌نشین", "status" => "active", "progress" => 0, "paid_amount" => 0,
            "start_date" => "", "due_date" => "۱۴۰۵/۰۹/۱۰",
        ])]]);

        $preview = $conversation->messages()->latest("id")->first();
        $this->assertSame("pending", data_get($preview->metadata, "pending_action.status"), $preview->content);
        $this->assertSame("2026-12-01", data_get($preview->metadata, "pending_action.payload.due_date"));
    }

    public function test_sending_shows_the_message_at_once_and_replies_only_once(): void
    {
        Http::fake(["api.openai.test/*" => Http::response(["choices" => [["message" => ["role" => "assistant", "content" => "سلام!"]]]])]);

        $page = Livewire::test(AssistantChat::class)->set("message", "سلام")->call("sendMessage");

        // The first request only stores the message: no AI call yet.
        Http::assertNothingSent();
        $this->assertSame(["user"], AssistantConversation::firstOrFail()->messages()->pluck("role")->all());

        $page->call("generateReply")->call("generateReply");
        Http::assertSentCount(1);
        $this->assertSame(["user", "assistant"], AssistantConversation::firstOrFail()->messages()->pluck("role")->all());
    }

    public function test_several_actions_in_one_message_each_get_a_preview_and_can_be_confirmed_together(): void
    {
        $day = now("Asia/Tehran")->addDay()->format("Y-m-d");
        $call = fn ($name, $args) => ["id" => uniqid(), "type" => "function", "function" => ["name" => $name, "arguments" => json_encode($args)]];
        Http::fake(["api.openai.test/*" => Http::response(["choices" => [["message" => ["role" => "assistant", "content" => null, "tool_calls" => [
            $call("create_work_task", ["title" => "طراحی لوگو", "priority" => "high"]),
            $call("create_work_reminder", ["title" => "زنگ به مشتری", "remind_at" => "$day 10:00"]),
            $call("create_client", ["name" => "آقای رضایی", "status" => "lead"]),
        ]]]]])]);

        $page = Livewire::test(AssistantChat::class)->set("message", "سه تا کار ثبت کن")->call("sendMessage")->call("generateReply");

        $pending = AssistantConversation::firstOrFail()->messages()->get()->filter(fn ($m) => data_get($m->metadata, "pending_action.status") === "pending");
        $this->assertCount(3, $pending);
        $page->assertSee("تأیید و ثبت همه");

        $page->call("confirmAllPending")->assertNotified();
        $this->assertDatabaseCount("work_tasks", 1);
        $this->assertDatabaseCount("work_reminders", 1);
        $this->assertDatabaseCount("clients", 1);
    }
}
