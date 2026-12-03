<?php

namespace Tests\Feature;

use App\Filament\Resources\ClientResource\Pages\ListClients;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabs_separate_clients_leads_and_project_holders(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
        $client = Client::create(['name' => 'CL-ACTIVE', 'status' => 'active']);
        $lead = Client::create(['name' => 'CL-LEAD', 'status' => 'lead']);
        Client::create(['name' => 'CL-OFF', 'status' => 'inactive']);
        WorkProject::create(['client_id' => $client->id, 'title' => 'p', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0]);

        $page = Livewire::test(ListClients::class)
            ->assertSet('activeTab', 'active')->assertSee('CL-ACTIVE')->assertDontSee('CL-LEAD')->assertDontSee('CL-OFF')
            ->set('activeTab', 'lead')->assertSee('CL-LEAD')->assertDontSee('CL-ACTIVE')
            ->set('activeTab', 'with_project')->assertSee('CL-ACTIVE')->assertDontSee('CL-LEAD')
            ->set('activeTab', 'inactive')->assertSee('CL-OFF')->assertDontSee('CL-ACTIVE');

        $page->set('activeTab', 'lead')->callTableAction('convert', $lead);
        $this->assertSame('active', $lead->fresh()->status);
    }

    public function test_deactivate_and_new_project_from_the_menu(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
        $client = Client::create(['name' => 'رضایی', 'status' => 'lead', 'phone' => '09120000000']);

        $page = Livewire::test(ListClients::class)->set('activeTab', 'all')->assertSee('dir="ltr"', false);

        $page->callTableAction('newProject', $client, data: [
            'title' => 'سایت رضایی', 'start_date' => '۱۴۰۵/۰۸/۲۰', 'due_date' => '۱۴۰۵/۰۹/۲۰', 'budget' => '15,000,000',
        ])->assertHasNoTableActionErrors();
        $project = WorkProject::firstOrFail();
        $this->assertSame([$client->id, 15000000, 'active', '2026-11-11', '2026-12-11'],
            [$project->client_id, $project->budget, $project->status, $project->start_date->toDateString(), $project->due_date->toDateString()]);
        $this->assertSame('active', $client->fresh()->status); // a lead with a project becomes a client

        // Required fields.
        $page->callTableAction('newProject', $client, data: ['title' => '', 'start_date' => '', 'due_date' => '', 'budget' => ''])
            ->assertHasTableActionErrors(['title', 'start_date', 'due_date', 'budget']);

        $page = Livewire::test(ListClients::class)->set('activeTab', 'all');
        $page->callTableAction('deactivate', $client);
        $this->assertSame('inactive', $client->fresh()->status);
        Livewire::test(ListClients::class)->set('activeTab', 'inactive')->callTableAction('activate', $client->fresh());
        $this->assertSame('active', $client->fresh()->status);
    }
}
