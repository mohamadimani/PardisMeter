<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Filament\Pages\MorningReport;
use App\Filament\Resources\ClientResource\Pages\ListClients;
use App\Models\AssistantConversation;
use App\Models\Client;
use App\Models\ClientFollowup;
use App\Models\DailyReport;
use App\Models\User;
use App\Models\WorkProject;
use App\Support\ExecutiveReport\MorningReportService;
use App\Support\ExecutiveReport\ReportPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Phase 3: client follow-up tracking and the reasons it adds to the report. */
class ClientFollowupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-12 10:00', 'Asia/Tehran'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function customers(): array
    {
        return collect(app(MorningReportService::class)->build(new ReportPeriod())['customers']['clients'])->keyBy('name')->all();
    }

    protected function client(string $name, string $status, string $createdAgo = '30 days'): Client
    {
        $client = Client::create(['name' => $name, 'status' => $status]);
        $client->forceFill(['created_at' => now()->sub($createdAgo)])->saveQuietly();

        return $client;
    }

    public function test_the_latest_followup_sets_the_clients_state(): void
    {
        $c = $this->client('رضایی', 'active');
        $c->followups()->create(['contacted_at' => now()->subDays(5), 'channel' => 'call', 'next_followup_at' => '2026-11-20', 'waiting_on' => 'client']);
        $last = $c->followups()->create(['contacted_at' => now()->subDay(), 'channel' => 'message', 'waiting_on' => 'us']);

        $c->refresh();
        $this->assertTrue($c->last_contacted_at->equalTo($last->contacted_at));
        $this->assertNull($c->next_followup_at);
        $this->assertSame('us', $c->waiting_on);

        $last->delete();
        $c->refresh();
        $this->assertSame('2026-11-20', $c->next_followup_at->toDateString());
    }

    public function test_followup_reasons_in_the_morning_report(): void
    {
        $due = $this->client('موعدش رسیده', 'active');
        $due->followups()->create(['contacted_at' => now()->subDays(3), 'channel' => 'call', 'next_followup_at' => '2026-11-12']);

        $waiting = $this->client('منتظر ما', 'active');
        $waiting->followups()->create(['contacted_at' => now()->subDays(2), 'channel' => 'message', 'waiting_on' => 'us']);

        $quiet = $this->client('پروژه‌دار ساکت', 'active');
        WorkProject::create(['client_id' => $quiet->id, 'title' => 'سایت', 'status' => 'active', 'progress' => 10, 'paid_amount' => 0]);
        $quiet->followups()->create(['contacted_at' => now()->subDays(20), 'channel' => 'call']);

        $this->client('سرنخ فراموش‌شده', 'lead', '10 days');
        $this->client('سرنخ تازه', 'lead', '2 days');                // too new: not listed
        $talked = $this->client('تازه حرف زدیم', 'active');
        WorkProject::create(['client_id' => $talked->id, 'title' => 'فروشگاه', 'status' => 'active', 'progress' => 10, 'paid_amount' => 0]);
        $talked->followups()->create(['contacted_at' => now()->subDays(3), 'channel' => 'call']); // recent: not listed

        $c = $this->customers();
        $this->assertStringContainsString('موعد پیگیری برنامه‌ریزی‌شده امروز است', $c['موعدش رسیده']['reasons'][0]);
        $this->assertTrue($c['موعدش رسیده']['today']);
        $this->assertStringContainsString('منتظر پاسخ یا اقدام ماست', $c['منتظر ما']['reasons'][0]);
        $this->assertStringContainsString('20 روز است تماسی ثبت نشده', $c['پروژه‌دار ساکت']['reasons'][0]);
        $this->assertSame(20, $c['پروژه‌دار ساکت']['days_since_contact']);
        $this->assertStringContainsString('سرنخ 10 روز بدون پیگیری', $c['سرنخ فراموش‌شده']['reasons'][0]);
        $this->assertArrayNotHasKey('سرنخ تازه', $c);
        $this->assertArrayNotHasKey('تازه حرف زدیم', $c);
    }

    public function test_followup_button_in_the_client_list(): void
    {
        $c = $this->client('شاه‌نشین', 'active');

        Livewire::test(ListClients::class)
            ->callTableAction('followup', $c, data: ['channel' => 'call', 'note' => 'قرار شد طرح را بفرستیم', 'waiting_on' => 'us', 'next_followup_at' => '۱۴۰۵/۰۸/۲۴'])
            ->assertHasNoTableActionErrors();

        $c->refresh();
        $this->assertSame('us', $c->waiting_on);
        $this->assertSame('2026-11-15', $c->next_followup_at->toDateString());
        $this->assertSame('قرار شد طرح را بفرستیم', ClientFollowup::firstOrFail()->note);
    }

    public function test_followup_logged_from_chat_after_confirmation(): void
    {
        config(['services.openai.key' => 'k', 'services.openai.base_url' => 'https://api.ai.test/v1']);
        $c = $this->client('حامد تقوی', 'active');
        Http::fake(['api.ai.test/*' => Http::response(['choices' => [['message' => ['content' => null, 'tool_calls' => [[
            'id' => '1', 'type' => 'function', 'function' => ['name' => 'log_client_followup', 'arguments' => json_encode([
                'client_ref' => 'حامد تقوی', 'channel' => 'call', 'note' => 'پیش‌پرداخت را هفته‌ی بعد می‌دهد', 'next_followup_date' => '۱۴۰۵/۰۸/۲۴', 'waiting_on' => 'client',
            ])],
        ]]]]]])]);

        $page = Livewire::test(AssistantChat::class)->set('message', 'با حامد تقوی تماس گرفتم')->call('sendMessage')->call('generateReply');
        $this->assertSame(0, ClientFollowup::count()); // nothing saved before confirming
        $page->call('confirmAllPending');

        $c->refresh();
        $this->assertSame(1, ClientFollowup::count());
        $this->assertSame('client', $c->waiting_on);
        $this->assertSame('2026-11-15', $c->next_followup_at->toDateString());
    }

    public function test_a_report_built_without_ai_gets_analysed_once_ai_is_configured(): void
    {
        config(['services.openai.key' => null]);
        $report = app(MorningReportService::class)->forToday();
        $this->assertSame('skipped', $report->ai_status);

        config(['services.openai.key' => 'k', 'services.openai.base_url' => 'https://api.ai.test/v1']);
        Http::fake(['api.ai.test/*' => Http::response(['choices' => [['message' => ['content' => 'خلاصه: روز آرام.']]]])]);

        Livewire::test(MorningReport::class)->call('runAnalysis');

        $this->assertSame('ok', DailyReport::firstOrFail()->ai_status);
    }
}
