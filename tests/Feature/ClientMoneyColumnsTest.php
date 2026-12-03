<?php

namespace Tests\Feature;

use App\Filament\Resources\ClientResource\Pages\ListClients;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientMoneyColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_and_debt_across_all_projects(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
        $c = Client::create(['name' => 'مهدی عبداللهی', 'status' => 'active']);
        $a = WorkProject::create(['client_id' => $c->id, 'title' => 'کیدلی', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0, 'budget' => 10000000]);
        $b = WorkProject::create(['client_id' => $c->id, 'title' => 'نقاشی', 'status' => 'completed', 'progress' => 100, 'paid_amount' => 0, 'budget' => 6000000]);
        $tx = fn ($p, $status, $amount, $client = null) => WorkTransaction::create(['work_project_id' => $p?->id, 'client_id' => $client, 'type' => 'income', 'status' => $status, 'title' => 'x', 'amount' => $amount, 'transaction_date' => now()->toDateString()]);
        $tx($a, 'paid', 5000000);          // via project only (no client_id)
        $tx($b, 'paid', 6000000, $c->id);  // fully paid project
        $tx(null, 'pending', 1000000, $c->id); // pending, no contract
        $tx(null, 'paid', 500000, $c->id);     // paid, no project

        $this->assertSame(11500000, $c->paidTotal());
        $this->assertSame(6000000, $c->debtTotal()); // 5M left on Kidly + 1M pending

        Client::create(['name' => 'بی‌اطلاعات', 'status' => 'active']);
        Livewire::test(ListClients::class)->assertSee('11,500,000 تومان')->assertSee('6,000,000 تومان')->assertSee('—');
    }
}
