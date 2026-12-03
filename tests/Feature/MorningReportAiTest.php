<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Filament\Pages\MorningReport;
use App\Models\User;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use App\Support\ExecutiveReport\AIExecutiveAnalysisService;
use App\Support\ExecutiveReport\MorningReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Phase 2: the AI manager's note, its failure modes, and the chat link. */
class MorningReportAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-12 10:00', 'Asia/Tehran'));
        config(['services.openai.key' => 'k', 'services.openai.base_url' => 'https://api.ai.test/v1']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));

        WorkTask::create(['title' => 'درگاه زرین‌پال', 'status' => 'todo', 'priority' => 'urgent', 'due_at' => Carbon::parse('2026-11-11 12:00', 'Asia/Tehran')->utc()]);
        WorkTransaction::create(['type' => 'income', 'status' => 'pending', 'title' => 'قسط ایرانسل', 'amount' => 12000000, 'transaction_date' => '2026-11-05']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_analysis_is_written_from_the_computed_numbers_only(): void
    {
        Http::fake(['api.ai.test/*' => Http::response(['choices' => [['message' => ['content' => "خلاصه: یک پرداخت معوق داری.\n۱. قسط ایرانسل"]]]])]);

        $report = app(MorningReportService::class)->forToday();
        $this->assertSame('pending', $report->ai_status);

        $report = app(AIExecutiveAnalysisService::class)->analyse($report);

        $this->assertSame('ok', $report->ai_status);
        $this->assertStringContainsString('قسط ایرانسل', $report->ai_analysis);
        Http::assertSent(function ($request) {
            $system = $request['messages'][0]['content'];
            $data = json_decode($request['messages'][1]['content'], true);

            return str_contains($system, 'هیچ عدد')            // told not to invent numbers
                && $data['finance_toman']['receivable_total'] === 12000000 // sums come from Laravel
                && $data['priorities'][0]['title'] === 'پیگیری دریافت: قسط ایرانسل'
                && ! isset($data['sql']) && ! array_key_exists('tools', $request->data()); // no tools, no DB access
        });
    }

    public function test_api_outage_keeps_the_statistics_and_offers_a_retry(): void
    {
        Http::fake(['api.ai.test/*' => Http::response(['error' => ['message' => 'down']], 503)]);

        Livewire::test(MorningReport::class)
            ->call('runAnalysis')
            ->assertOk()
            ->assertSee('درگاه زرین‌پال')   // numbers still shown
            ->assertSee('تلاش دوباره')
            ->assertSee('موقتاً پاسخ نمی‌دهد');

        $this->assertSame('failed', app(MorningReportService::class)->forToday()->ai_status);
    }

    public function test_without_an_api_key_the_report_still_works(): void
    {
        config(['services.openai.key' => null]);
        Http::fake();

        Livewire::test(MorningReport::class)->assertOk()->assertSee('درگاه زرین‌پال')->assertSee('اتصال هوش مصنوعی روی سرور تنظیم نشده');
        $this->assertSame('skipped', app(MorningReportService::class)->forToday()->ai_status);
        Http::assertNothingSent();
    }

    public function test_scheduled_command_builds_and_analyses_once(): void
    {
        Http::fake(['api.ai.test/*' => Http::response(['choices' => [['message' => ['content' => 'خلاصه: روز آرامی است.']]]])]);

        $this->artisan('morning-report:generate')->assertSuccessful();
        $this->artisan('morning-report:generate')->assertSuccessful(); // already ok: no second call

        Http::assertSentCount(1);
        $this->assertSame('ok', app(MorningReportService::class)->forToday()->ai_status);
    }

    public function test_refresh_clears_the_old_note(): void
    {
        Http::fake(['api.ai.test/*' => Http::response(['choices' => [['message' => ['content' => 'یادداشت قدیمی']]]])]);
        $service = app(MorningReportService::class);
        app(AIExecutiveAnalysisService::class)->analyse($service->forToday());

        $fresh = $service->forToday(null, true);
        $this->assertNull($fresh->ai_analysis);
        $this->assertSame('pending', $fresh->ai_status);
    }

    public function test_chat_gets_todays_report_as_context(): void
    {
        Http::fake(['api.ai.test/*' => Http::sequence()
            ->push(['choices' => [['message' => ['content' => 'یادداشت مدیر: اول قسط ایرانسل.']]]])
            ->push(['choices' => [['message' => ['content' => 'چون ۷ روز از سررسیدش گذشته.']]]])]);
        app(AIExecutiveAnalysisService::class)->analyse(app(MorningReportService::class)->forToday());

        Livewire::test(AssistantChat::class)->set('message', 'چرا قسط ایرانسل اولویت اول است؟')->call('sendMessage')->call('generateReply');

        Http::assertSent(function ($request) {
            $system = $request['messages'][0]['content'] ?? '';

            return str_contains($system, 'morning_report') && str_contains($system, 'پیگیری دریافت: قسط ایرانسل')
                && str_contains($system, 'یادداشت مدیر: اول قسط ایرانسل.');
        });
    }
}
