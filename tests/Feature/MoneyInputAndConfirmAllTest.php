<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Filament\Resources\WorkProjectResource\Pages\CreateWorkProject;
use App\Filament\Resources\WorkTransactionResource\Pages\CreateWorkTransaction;
use App\Models\AssistantConversation;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class MoneyInputAndConfirmAllTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
    }

    public function test_money_to_int(): void
    {
        $this->assertSame(12500000, Money::toInt('12,500,000'));
        $this->assertSame(12500000, Money::toInt('۱۲٬۵۰۰٬۰۰۰'));
        $this->assertSame(0, Money::toInt(''));
        $this->assertSame(42, Money::toInt(42));
    }

    public function test_amount_with_separators_is_saved_as_a_number(): void
    {
        Livewire::test(CreateWorkTransaction::class)
            ->fillForm(['title' => 'پیش‌پرداخت', 'type' => 'income', 'amount' => '12,500,000', 'status' => 'paid', 'transaction_date' => '۱۴۰۵/۰۸/۲۰'])
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame(12500000, WorkTransaction::firstOrFail()->amount);

        Livewire::test(CreateWorkProject::class)
            ->fillForm(['title' => 'سایت', 'status' => 'active', 'progress' => 0, 'budget' => '30,000,000'])
            ->call('create')->assertHasNoFormErrors();
        $project = WorkProject::firstOrFail();
        // Received is not typed any more; it comes from transactions.
        $this->assertSame([30000000, 0], [$project->budget, $project->paid_amount]);
    }

    public function test_confirm_all_finds_pending_items_stored_as_mysql_formats_json(): void
    {
        $conversation = AssistantConversation::create(['user_id' => auth()->id(), 'title' => 'x']);
        foreach (['کار یک', 'کار دو'] as $title) {
            $message = $conversation->messages()->create(['role' => 'assistant', 'content' => 'p',
                'metadata' => ['pending_action' => ['type' => 'task', 'status' => 'pending', 'payload' => ['title' => $title, 'priority' => 'normal']]]]);
            // MySQL's JSON column hands the text back with a space after each colon.
            DB::table('assistant_messages')->where('id', $message->id)->update(['metadata' => str_replace('":', '": ', $message->getRawOriginal('metadata'))]);
        }

        Livewire::test(AssistantChat::class)->set('conversationId', $conversation->id)->call('confirmAllPending');

        $this->assertSame(2, WorkTask::count());
    }

    public function test_pricing_pages_with_amount_fields_render(): void
    {
        foreach ([\App\Filament\Resources\PricingFeatureResource::class, \App\Filament\Resources\PricingTabResource::class] as $resource) {
            $this->get($resource::getUrl("create"))->assertOk()->assertSee("data-toman", false);
        }
        $this->get(\App\Filament\Resources\PricingRequestResource::getUrl("index"))->assertOk();
    }
}
