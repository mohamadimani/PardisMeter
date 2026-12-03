<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AssistantVoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'test-key', 'services.openai.base_url' => 'https://api.gapgpt.test/v1']);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
    }

    public function test_voice_note_is_transcribed_into_the_message_box(): void
    {
        Http::fake(['api.gapgpt.test/v1/audio/transcriptions' => Http::response(['text' => 'فردا ساعت ده یادم بنداز'])]);

        Livewire::test(AssistantChat::class)
            ->set('message', 'سلام')
            ->set('voice', UploadedFile::fake()->create('voice.webm', 20, 'audio/webm'))
            ->call('transcribeVoice')
            ->assertSet('message', 'سلام فردا ساعت ده یادم بنداز')
            ->assertSet('voice', null);

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/audio/transcriptions')
            && collect($request->data())->contains(fn ($part) => ($part['name'] ?? null) === 'model' && $part['contents'] === 'whisper-1'));
    }

    public function test_failed_transcription_keeps_the_message_and_notifies(): void
    {
        Http::fake(['api.gapgpt.test/*' => Http::response(['error' => ['code' => 'insufficient_quota']], 429)]);

        Livewire::test(AssistantChat::class)
            ->set('message', 'متن قبلی')
            ->set('voice', UploadedFile::fake()->create('voice.webm', 20, 'audio/webm'))
            ->call('transcribeVoice')
            ->assertSet('message', 'متن قبلی')
            ->assertNotified();
    }
}
