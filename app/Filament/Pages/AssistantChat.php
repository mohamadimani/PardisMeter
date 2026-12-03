<?php

namespace App\Filament\Pages;

use App\Models\AssistantConversation;
use App\Models\AssistantMessage;
use App\Models\Client;
use App\Models\WorkProject;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use App\Support\AdminPermissions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class AssistantChat extends Page
{
    use \Livewire\WithFileUploads;

    /** Voice note from the microphone button, transcribed into $message. */
    public $voice = null;
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = null;
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.assistant-chat';

    public ?int $conversationId = null;
    public string $message = '';

    /** True between sending a message and its reply: shows the typing bubble. */
    public bool $thinking = false;

    public static function getNavigationLabel(): string { return 'گفتگو با دستیار'; }
    public function getTitle(): string { return 'گفتگو با دستیار'; }
    public static function canAccess(): bool { return AdminPermissions::allows(static::class); }

    public function mount(): void
    {
        $conversation = AssistantConversation::query()->where('user_id', auth()->id())->latest('updated_at')->first();
        if ($conversation) $this->conversationId = $conversation->id;
    }

    public function startNewConversation(): void
    {
        $conversation = AssistantConversation::create(['user_id' => auth()->id(), 'title' => 'گفتگوی جدید']);
        $this->conversationId = $conversation->id;
        $this->message = '';
    }

    public function sendMessage(): void
    {
        $text = trim($this->message);
        if ($text === '') return;
        $this->validate(['message' => 'required|string|max:5000']);

        $conversation = $this->conversation();
        AssistantMessage::create(['assistant_conversation_id' => $conversation->id, 'role' => 'user', 'content' => $text]);
        if ($conversation->title === 'گفتگوی جدید') $conversation->update(['title' => mb_substr($text, 0, 60)]);
        $this->message = '';

        // Two requests instead of one: this one returns at once, so the
        // owner's message and a "typing" bubble appear immediately; the
        // browser then asks for the reply, which waits on the AI service.
        // Before, nothing changed on screen until the whole answer arrived.
        $this->thinking = true;
        $this->js('$wire.generateReply()');
    }

    /**
     * Answers the latest user message. Called by the browser right after
     * sendMessage(); does nothing if that message already has a reply, so a
     * repeated call cannot answer twice.
     */
    public function generateReply(): void
    {
        $this->thinking = false;
        $conversation = $this->conversation();
        $last = $conversation->messages()->latest('id')->first();
        if (! $last || $last->role !== 'user') {
            return;
        }
        $text = $last->content;

        $apiKey = config('services.openai.key');
        if (blank($apiKey)) {
            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => 'پیامت ذخیره شد. برای فعال شدن پاسخ هوشمند، کلید API در تنظیمات سرور با نام OPENAI_API_KEY ثبت نشده است. بعد از تنظیم کلید، همین گفتگو آماده‌ی ادامه است.',
            ]);
            return;
        }

        try {
            // 12 recent messages are enough context; every extra one is sent
            // (and paid for) on each turn.
            $history = $conversation->messages()->latest('id')->limit(12)->get()->reverse()
                ->map(fn (AssistantMessage $item) => ['role' => $item->role, 'content' => $item->content])->values()->all();

            $response = Http::withToken($apiKey)->acceptJson()->timeout(60)
                ->post(rtrim(config('services.openai.base_url'), '/') . '/chat/completions', [
                    'model' => config('services.openai.model', 'gpt-4o-mini'),
                    'messages' => array_merge([['role' => 'system', 'content' => $this->systemPrompt($text)]], $history),
                    'tools' => $this->assistantTools(),
                    'tool_choice' => 'auto',
                    'temperature' => 0.3,
                ])->throw()->json();

            $assistantResponse = data_get($response, 'choices.0.message');
            $toolCalls = data_get($assistantResponse, 'tool_calls', []);

            if (is_array($toolCalls) && count($toolCalls) > 0) {
                // Several actions in one message: one preview each, so every
                // one is still confirmed (or cancelled) on its own, plus a
                // "confirm all" button in the view. Capped to keep a runaway
                // reply from flooding the chat.
                foreach (array_slice($toolCalls, 0, 20) as $toolCall) {
                    try {
                        $this->storePendingAction($conversation, $toolCall);
                    } catch (RuntimeException $exception) {
                        AssistantMessage::create([
                            'assistant_conversation_id' => $conversation->id,
                            'role' => 'assistant',
                            'content' => $exception->getMessage(),
                        ]);
                    }
                }
                return;
            }

            $answer = data_get($assistantResponse, 'content');
            if (! is_string($answer) || trim($answer) === '') throw new RuntimeException('پاسخ معتبری از سرویس هوش مصنوعی دریافت نشد.');

            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => trim($answer),
                'metadata' => ['model' => config('services.openai.model', 'gpt-4o-mini')],
            ]);
        } catch (Throwable $exception) {
            report($exception);
            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $this->failureMessage($exception),
            ]);
            Notification::make()->title('ارتباط با دستیار برقرار نشد')->warning()->send();
        }
    }

    /**
     * Microphone button: the browser records, uploads the clip through
     * Livewire, and this sends it to the same OpenAI-compatible API (GapGPT)
     * for speech-to-text. The text lands in the message box for the owner to
     * check and send; nothing is sent to the chat automatically.
     */
    public function transcribeVoice(): void
    {
        $this->validate(['voice' => ['required', 'file', 'max:10240']]);

        $apiKey = config('services.openai.key');
        if (blank($apiKey)) {
            Notification::make()->title('کلید API روی سرور تنظیم نشده است.')->warning()->send();
            $this->reset('voice');

            return;
        }

        try {
            $extension = strtolower($this->voice->getClientOriginalExtension() ?: 'webm');
            $text = Http::withToken($apiKey)->acceptJson()->timeout(90)
                ->attach('file', file_get_contents($this->voice->getRealPath()), 'voice.' . $extension)
                ->post(rtrim(config('services.openai.base_url'), '/') . '/audio/transcriptions', [
                    'model' => config('services.openai.transcribe_model', 'whisper-1'),
                    'language' => 'fa',
                ])->throw()->json('text');

            $text = trim((string) $text);
            if ($text === '') {
                Notification::make()->title('صدایی تشخیص داده نشد؛ دوباره و کمی بلندتر امتحان کن.')->warning()->send();
            } else {
                $this->message = trim($this->message . ' ' . $text);
            }
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title('تبدیل صدا به متن ناموفق بود')->body($this->failureMessage($exception, ''))->warning()->send();
        } finally {
            $this->voice?->delete();
            $this->reset('voice');
        }
    }

    /**
     * A message the owner can act on. Everything used to end in one generic
     * line, so "no credit left" (HTTP 429) looked like a broken server.
     */
    protected function failureMessage(Throwable $exception, string $saved = ' پیامت ذخیره شده و بعد از رفع مشکل می‌تونی دوباره بفرستی.'): string
    {
        return \App\Support\Ai\AiClient::describeFailure($exception, $saved);
    }

    /**
     * "2026-11-12 10:00" (or 2026-11-12T10:00:00 with any offset) → that clock
     * time in Tehran, as UTC. The offset is ignored on purpose: the user always
     * speaks Tehran time, and small models get the offset arithmetic wrong
     * (asked for 10:00, gpt-4o-mini once sent 07:30+03:30).
     */
    public static function tehranWallClockToUtc(string $value): ?Carbon
    {
        if (! preg_match('/^(\d{4}-\d{2}-\d{2})(?:[T ](\d{1,2}):(\d{2}))?/', trim($value), $m)) {
            return null;
        }

        try {
            return Carbon::createFromFormat(
                'Y-m-d H:i',
                sprintf('%s %02d:%02d', $m[1], (int) ($m[2] ?? 0), (int) ($m[3] ?? 0)),
                \App\Support\LocalizedDate::displayTimezone(),
            )->utc();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * A calendar date from the model → Gregorian "Y-m-d", or null when empty.
     * Years before 1700 are read as Jalali. Anything unrecognised is returned
     * unchanged so validation reports it.
     */
    public static function normalizeCalendarDate(mixed $value): mixed
    {
        if (blank($value)) {
            return null;
        }

        $text = strtr(trim((string) $value), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        if (! preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $text, $m)) {
            return $value;
        }

        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];

        if ($y < 1700) {
            return \App\Support\LocalizedDate::fromJalali(sprintf('%04d/%02d/%02d', $y, $mo, $d)) ?? $value;
        }

        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : $value;
    }

    /** A stored UTC instant as Tehran Jalali date and time, for previews and context. */
    protected function localTime(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return \App\Support\LocalizedDate::toJalaliDateTime($value instanceof \DateTimeInterface ? $value : Carbon::parse($value));
    }

    /**
     * Tool calls only create a review proposal. They never write business records.
     */
    protected function storePendingAction(AssistantConversation $conversation, array $toolCall): void
    {
        $name = data_get($toolCall, 'function.name');
        $arguments = data_get($toolCall, 'function.arguments');
        if (! in_array($name, ['create_work_task', 'create_work_reminder', 'create_client', 'create_work_project', 'create_work_transaction', 'update_work_task', 'update_work_reminder', 'log_client_followup'], true) || ! is_string($arguments)) {
            throw new RuntimeException('عملیات درخواستی توسط دستیار پشتیبانی نمی‌شود.');
        }

        $payload = json_decode($arguments, true);
        if (! is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('جزئیات عملیات از طرف دستیار قابل خواندن نبود. لطفاً درخواست را واضح‌تر بیان کن.');
        }

        $rules = match ($name) {
            'create_work_task' => [
                'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:3000'],
                'priority' => ['required', 'in:low,normal,high,urgent'], 'due_at' => ['nullable', 'date'],
                'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'work_project_id' => ['nullable', 'integer', 'exists:work_projects,id'],
            ],
            'create_work_reminder' => [
                'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:3000'],
                'remind_at' => ['required', 'date', 'after:now'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'],
                'work_project_id' => ['nullable', 'integer', 'exists:work_projects,id'], 'work_task_id' => ['nullable', 'integer', 'exists:work_tasks,id'],
            ],
            'create_client' => [
                'name' => ['required', 'string', 'max:255'], 'company' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:255'],
                'source' => ['nullable', 'string', 'max:100'], 'status' => ['required', 'in:lead,active,inactive'], 'notes' => ['nullable', 'string', 'max:3000'],
            ],
            'create_work_project' => [
                'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:3000'],
                'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'status' => ['required', 'in:planning,active,on_hold,completed,cancelled'],
                'progress' => ['required', 'integer', 'between:0,100'], 'budget' => ['nullable', 'integer', 'min:0'],
                'paid_amount' => ['nullable', 'integer', 'min:0'], 'start_date' => ['nullable', 'date'], 'due_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'notes' => ['nullable', 'string', 'max:3000'],
            ],
            'create_work_transaction' => [
                'title' => ['required', 'string', 'max:255'], 'type' => ['required', 'in:income,expense'],
                'amount' => ['required', 'integer', 'min:1'], 'transaction_date' => ['required', 'date'],
                'status' => ['required', 'in:paid,pending'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'],
                'work_project_id' => ['nullable', 'integer', 'exists:work_projects,id'], 'notes' => ['nullable', 'string', 'max:3000'],
            ],
            'update_work_task' => [
                'task_id' => ['required', 'integer', 'exists:work_tasks,id'], 'title' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['sometimes', 'nullable', 'string', 'max:3000'], 'priority' => ['sometimes', 'required', 'in:low,normal,high,urgent'],
                'status' => ['sometimes', 'required', 'in:todo,doing,done,cancelled'], 'due_at' => ['sometimes', 'nullable', 'date'],
            ],
            'update_work_reminder' => [
                'reminder_id' => ['required', 'integer', 'exists:work_reminders,id'], 'title' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['sometimes', 'nullable', 'string', 'max:3000'], 'remind_at' => ['sometimes', 'required', 'date', 'after:now'],
                'completed' => ['sometimes', 'boolean'],
            ],
            'log_client_followup' => [
                'client_id' => ['nullable', 'integer', 'exists:clients,id', 'required_without:client_ref'], 'client_ref' => ['nullable', 'string', 'max:100'],
                'channel' => ['required', 'in:call,message,meeting,other'], 'note' => ['nullable', 'string', 'max:3000'],
                'next_followup_date' => ['nullable', 'date'], 'waiting_on' => ['nullable', 'in:us,client'],
            ],
        };

        // Temporary references between items proposed in the same message
        // (a project for a client that is not saved yet). `ref` names an item;
        // `*_ref` points at one. Resolved to real ids on confirm (resolveRefs).
        $refRule = ['nullable', 'string', 'max:100'];
        $rules += match ($name) {
            'create_client' => ['ref' => $refRule],
            'create_work_project' => ['ref' => $refRule, 'client_ref' => $refRule],
            'create_work_task' => ['ref' => $refRule, 'client_ref' => $refRule, 'project_ref' => $refRule],
            'create_work_reminder' => ['client_ref' => $refRule, 'project_ref' => $refRule, 'task_ref' => $refRule],
            'create_work_transaction' => ['client_ref' => $refRule, 'project_ref' => $refRule],
            default => [],
        };

        // Calendar dates may come back Jalali ("1405/08/25"), with Persian digits
        // or empty; turn them into Gregorian Y-m-d before validating.
        foreach (['start_date', 'due_date', 'transaction_date', 'next_followup_date'] as $field) {
            if (array_key_exists($field, $payload)) {
                $payload[$field] = static::normalizeCalendarDate($payload[$field]);
            }
        }

        $validator = Validator::make($payload, $rules, [
            'date' => 'تاریخ :attribute معتبر نیست.',
            'required' => ':attribute لازم است.',
        ], [
            'start_date' => 'شروع', 'due_date' => 'تحویل', 'transaction_date' => 'تراکنش',
            'remind_at' => 'زمان یادآوری', 'amount' => 'مبلغ', 'title' => 'عنوان', 'name' => 'نام',
        ]);
        if ($validator->fails()) {
            $details = collect($validator->errors()->all())->take(4)->implode('، ');
            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => 'برای آماده کردن ثبت، چند مورد نیاز به اصلاح یا تکمیل دارد: ' . $details . ' لطفاً اطلاعات را دقیق‌تر بگو.',
            ]);
            return;
        }

        $payload = $validator->validated();

        // The model sends Tehran wall-clock time; it is turned into UTC here,
        // once, so nothing downstream depends on the model's offset maths.
        foreach (['due_at', 'remind_at'] as $field) {
            if (filled($payload[$field] ?? null)) {
                $instant = static::tehranWallClockToUtc($payload[$field]);
                if (! $instant) {
                    AssistantMessage::create([
                        'assistant_conversation_id' => $conversation->id,
                        'role' => 'assistant',
                        'content' => 'زمان واردشده قابل فهم نبود. لطفاً تاریخ و ساعت را دقیق‌تر بگو.',
                    ]);

                    return;
                }
                if ($field === 'remind_at' && $instant->isPast()) {
                    AssistantMessage::create([
                        'assistant_conversation_id' => $conversation->id,
                        'role' => 'assistant',
                        'content' => 'زمان یادآوری (' . $this->localTime($instant) . ') گذشته است. لطفاً زمانی در آینده بگو.',
                    ]);

                    return;
                }
                $payload[$field] = $instant->toIso8601String();
            }
        }
        $type = match ($name) { 'create_work_task' => 'task', 'create_work_reminder' => 'reminder', 'create_client' => 'client', 'create_work_project' => 'project', 'create_work_transaction' => 'transaction', 'update_work_task' => 'task_update', 'log_client_followup' => 'followup', default => 'reminder_update' };

        // An edit that changes nothing: say so now, instead of a preview whose
        // confirm button can only fail.
        if (str_ends_with($type, '_update') && count(array_diff(array_keys($payload), ['task_id', 'reminder_id'])) === 0) {
            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => 'متوجه نشدم در ' . ($type === 'task_update' ? 'وظیفه' : 'یادآوری') . ' شماره‌ی ' . ($payload['task_id'] ?? $payload['reminder_id'])
                    . ' دقیقاً چه چیزی تغییر کند (عنوان، زمان، توضیحات یا انجام‌شدن). لطفاً همان تغییر را بگو.',
            ]);

            return;
        }

        if (in_array($type, ['task', 'reminder', 'project', 'transaction'], true)) {
            [$payload, $relationError] = $this->normalizeActionRelations($payload, $type);
        } else { $relationError = null; }

        if ($relationError) {
            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $relationError,
            ]);
            return;
        }
        AssistantMessage::create([
            'assistant_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $this->formatActionPreview($type, $payload),
            'metadata' => ['pending_action' => ['type' => $type, 'payload' => $payload, 'status' => 'pending']],
        ]);
    }

    protected function formatActionPreview(string $type, array $payload): string
    {
        $labels = ['task' => 'وظیفه', 'reminder' => 'یادآوری', 'client' => 'مشتری', 'project' => 'پروژه', 'transaction' => 'تراکنش مالی', 'task_update' => 'وظیفه', 'reminder_update' => 'یادآوری', 'followup' => 'پیگیری مشتری'];
        $label = $labels[$type] ?? 'مورد';

        if ($type === 'followup') {
            $client = filled($payload['client_id'] ?? null) ? Client::find($payload['client_id'])?->name : null;
            $lines = ['پیشنهاد ثبت پیگیری مشتری را آماده کردم:', '',
                'مشتری: ' . ($client ?? (($payload['client_ref'] ?? '—') . ' (اگر نباشد، ساخته می‌شود)')),
                'نوع ارتباط: ' . (\App\Models\ClientFollowup::CHANNELS[$payload['channel'] ?? ''] ?? '—'),
                'زمان: الان',
            ];
            if (filled($payload['note'] ?? null)) $lines[] = 'خلاصه: ' . $payload['note'];
            if (filled($payload['next_followup_date'] ?? null)) $lines[] = 'پیگیری بعدی: ' . \App\Support\LocalizedDate::toJalali(Carbon::parse($payload['next_followup_date']));
            if (filled($payload['waiting_on'] ?? null)) $lines[] = 'وضعیت: ' . (\App\Models\ClientFollowup::WAITING_ON[$payload['waiting_on']] ?? $payload['waiting_on']);
            $lines[] = '';
            $lines[] = 'آیا این اطلاعات را تأیید می‌کنی؟ تا قبل از تأیید تو هیچ تغییری در سامانه ذخیره نمی‌شود.';

            return implode("\n", $lines);
        }

        $actionWord = str_ends_with($type, '_update') ? 'ویرایش' : 'ثبت';
        $title = $payload['title'] ?? $payload['name'] ?? (($type === 'task_update' ? WorkTask::find($payload['task_id'] ?? 0)?->title : WorkReminder::find($payload['reminder_id'] ?? 0)?->title) ?? '—');
        $lines = ['پیشنهاد ' . $actionWord . ' ' . $label . ' را آماده کردم:', '', ($type === 'client' ? 'نام' : 'عنوان') . ': ' . $title];
        if (filled($payload['description'] ?? null)) $lines[] = 'توضیحات: ' . $payload['description'];
        if ($type === 'task_update' || $type === 'reminder_update') {
            $lines[] = 'شناسه: ' . ($payload['task_id'] ?? $payload['reminder_id']);
            // Times are listed below in Tehran time; raw ISO strings and
            // English enum values used to be printed here as-is.
            $values = [
                'priority' => ['low' => 'کم', 'normal' => 'معمولی', 'high' => 'زیاد', 'urgent' => 'فوری'],
                'status' => ['todo' => 'انجام‌نشده', 'doing' => 'در حال انجام', 'done' => 'انجام‌شده', 'cancelled' => 'لغوشده'],
            ];
            foreach (['title' => 'عنوان جدید', 'priority' => 'اولویت جدید', 'status' => 'وضعیت جدید'] as $field => $caption) {
                if (array_key_exists($field, $payload)) $lines[] = $caption . ': ' . ($values[$field][$payload[$field]] ?? $payload[$field]);
            }
            if (array_key_exists('due_at', $payload) && blank($payload['due_at'])) $lines[] = 'موعد جدید: بدون موعد';
            if (array_key_exists('completed', $payload)) $lines[] = 'وضعیت جدید: ' . ($payload['completed'] ? 'انجام‌شده' : 'در انتظار');
        }
        if ($type === 'client') {
            if (filled($payload['company'] ?? null)) $lines[] = 'شرکت: ' . $payload['company'];
            if (filled($payload['phone'] ?? null)) $lines[] = 'تلفن: ' . $payload['phone'];
            $lines[] = 'وضعیت: ' . (['lead'=>'سرنخ','active'=>'فعال','inactive'=>'غیرفعال'][$payload['status']] ?? $payload['status']);
        }
        if ($type === 'project') {
            $lines[] = 'وضعیت: ' . (['planning'=>'در برنامه','active'=>'در حال انجام','on_hold'=>'متوقف','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده'][$payload['status']] ?? $payload['status']);
            $lines[] = 'پیشرفت: ' . $payload['progress'] . '٪';
            if (isset($payload['budget'])) $lines[] = 'بودجه: ' . number_format($payload['budget']) . ' تومان';
            if (filled($payload['due_date'] ?? null)) $lines[] = 'موعد تحویل: ' . \App\Support\LocalizedDate::toJalali(Carbon::parse($payload['due_date']));
        }
        if ($type === 'transaction') {
            $lines[] = 'نوع: ' . ($payload['type'] === 'income' ? 'دریافتی' : 'هزینه');
            $lines[] = 'مبلغ: ' . number_format($payload['amount']) . ' تومان';
            $lines[] = 'تاریخ: ' . \App\Support\LocalizedDate::toJalali(Carbon::parse($payload['transaction_date']));
            $lines[] = 'وضعیت: ' . ($payload['status'] === 'paid' ? 'پرداخت‌شده' : 'در انتظار');
        }

        if ($type === 'task') {
            $priorities = ['low' => 'کم', 'normal' => 'معمولی', 'high' => 'زیاد', 'urgent' => 'فوری'];
            $lines[] = 'اولویت: ' . ($priorities[$payload['priority']] ?? 'معمولی');
            if (filled($payload['due_at'] ?? null)) $lines[] = 'موعد انجام: ' . $this->localTime($payload['due_at']);
        } elseif ($type === 'reminder') {
            $lines[] = 'زمان یادآوری: ' . $this->localTime($payload['remind_at']);
        } elseif ($type === 'task_update' && filled($payload['due_at'] ?? null)) {
            $lines[] = 'موعد جدید: ' . $this->localTime($payload['due_at']);
        } elseif ($type === 'reminder_update' && filled($payload['remind_at'] ?? null)) {
            $lines[] = 'زمان جدید: ' . $this->localTime($payload['remind_at']);
        }

        if (filled($payload['client_ref'] ?? null) && blank($payload['client_id'] ?? null)) $lines[] = 'مشتری: ' . $payload['client_ref'] . ' (جدید؛ با تأیید این مورد ثبت و وصل می‌شود)';
        if (filled($payload['project_ref'] ?? null) && blank($payload['work_project_id'] ?? null)) $lines[] = 'پروژه: ' . $payload['project_ref'] . ' (جدید؛ با تأیید این مورد ثبت و وصل می‌شود)';
        if (filled($payload['task_ref'] ?? null) && blank($payload['work_task_id'] ?? null)) $lines[] = 'وظیفه‌ی مرتبط: ' . $payload['task_ref'] . ' (جدید؛ با تأیید این مورد ثبت و وصل می‌شود)';
        if (filled($payload['client_id'] ?? null)) $lines[] = 'مشتری: ' . (Client::find($payload['client_id'])?->name ?? '—');
        if (filled($payload['work_project_id'] ?? null)) $lines[] = 'پروژه: ' . (WorkProject::find($payload['work_project_id'])?->title ?? '—');
        if ($type === 'reminder' && filled($payload['work_task_id'] ?? null)) $lines[] = 'وظیفه مرتبط: ' . (WorkTask::find($payload['work_task_id'])?->title ?? '—');

        $lines[] = '';
        $lines[] = 'آیا این اطلاعات را تأیید می‌کنی؟ تا قبل از تأیید تو هیچ تغییری در سامانه ذخیره نمی‌شود.';
        return implode("\n", $lines);
    }

    public function confirmPendingAction(int $messageId): void
    {
        $conversation = $this->conversation();
        $created = false;
        $failure = null;

        // Data is re-validated on confirm. A failure there (e.g. a reminder
        // whose time passed while the preview waited) used to throw into
        // Livewire, which has no field to show it on, so nothing visible
        // happened. It now rolls back and tells the owner why.
        try {
            $this->runConfirmation($conversation, $messageId, $created, $failure);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $failure = 'ثبت نشد: ' . collect($exception->errors())->flatten()->take(3)->implode('، ')
                . ' لطفاً از دستیار بخواه پیشنهاد را با اطلاعات درست دوباره آماده کند.';
        }

        if ($failure) {
            Notification::make()->title($failure)->warning()->send();
            return;
        }

        if (! $created) {
            Notification::make()->title('این پیشنهاد قبلاً بررسی شده یا دیگر قابل ثبت نیست.')->warning()->send();
            return;
        }

        Notification::make()->title('اطلاعات با موفقیت ثبت شد.')->success()->send();
    }

    /**
     * Turns client_ref / project_ref / task_ref into real ids: finds the item
     * proposed in this conversation under that ref and, if it is still
     * waiting, confirms it first (so confirming a project also saves its new
     * client). Depth-limited, so a ref loop cannot recurse forever.
     *
     * @return array{0: array, 1: ?string}
     */
    protected function resolveRefs(AssistantConversation $conversation, array $payload, int $depth): array
    {
        $links = ['client_ref' => ['client', 'client_id'], 'project_ref' => ['project', 'work_project_id'], 'task_ref' => ['task', 'work_task_id']];

        foreach ($links as $refKey => [$refType, $idKey]) {
            $ref = $payload[$refKey] ?? null;
            unset($payload[$refKey]);
            if (blank($ref) || filled($payload[$idKey] ?? null)) {
                continue;
            }

            $source = $conversation->messages()->where('role', 'assistant')->latest('id')->get()
                ->first(fn (AssistantMessage $m) => data_get($m->metadata, 'pending_action.type') === $refType
                    && mb_strtolower(trim((string) data_get($m->metadata, 'pending_action.payload.ref'))) === mb_strtolower(trim((string) $ref)));

            if (! $source) {
                // Not proposed in this conversation: the model used the name
                // of something that already exists. Look it up; a client that
                // does not exist at all is created (the preview said "new").
                $existing = static::findExistingByName($refType, (string) $ref);
                if (! $existing && $refType === 'client') {
                    $existing = Client::create(['name' => mb_substr((string) $ref, 0, 255), 'status' => 'lead', 'created_by' => auth()->id()]);
                }
                if ($existing) {
                    $payload[$idKey] = $existing->getKey();
                }
                // A project or task that cannot be found: save without the link.
                continue;
            }

            $status = data_get($source->metadata, 'pending_action.status');
            if ($status === 'pending') {
                if ($depth >= 3) {
                    return [$payload, 'زنجیره‌ی موارد وابسته بیش از حد طولانی است.'];
                }
                $depCreated = false;
                $depFailure = null;
                $this->runConfirmation($conversation, $source->id, $depCreated, $depFailure, $depth + 1);
                if ($depFailure) {
                    return [$payload, 'ثبت «' . $ref . '» که این مورد به آن وابسته است ناموفق بود: ' . $depFailure];
                }
                $source->refresh();
                $status = data_get($source->metadata, 'pending_action.status');
            }

            if ($status !== 'confirmed' || ! data_get($source->metadata, 'pending_action.record_id')) {
                return [$payload, '«' . $ref . '» لغو شده؛ این مورد را بدون آن ثبت نمی‌کنم. دوباره از دستیار بخواه.'];
            }

            $payload[$idKey] = (int) data_get($source->metadata, 'pending_action.record_id');
        }

        return [$payload, null];
    }

    /** An existing client/project/task by name: exact match first, then the newest partial match. */
    public static function findExistingByName(string $type, string $name): ?\Illuminate\Database\Eloquent\Model
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        [$query, $columns] = match ($type) {
            'client' => [Client::query(), ['name', 'company']],
            'project' => [WorkProject::query(), ['title']],
            default => [WorkTask::query(), ['title']],
        };

        foreach ($columns as $column) {
            if ($exact = (clone $query)->where($column, $name)->latest('id')->first()) {
                return $exact;
            }
        }

        $like = '%' . addcslashes($name, '%_\\') . '%';

        return (clone $query)->where(function ($q) use ($columns, $like) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'like', $like);
            }
        })->latest('id')->first();
    }

    /** «تأیید همه»: confirms every pending preview in this conversation, oldest first. */
    public function confirmAllPending(): void
    {
        $conversation = $this->conversation();
        // Filtered in PHP, not with LIKE on the JSON text: MySQL's JSON column
        // stores it as {"status": "pending"} (space after the colon), so a
        // '"status":"pending"' pattern matched nothing and «تأیید همه» saved
        // 0 items on the host while every test (SQLite) passed.
        $ids = $conversation->messages()->where('role', 'assistant')->whereNotNull('metadata')->orderBy('id')->get()
            ->filter(fn (AssistantMessage $m) => data_get($m->metadata, 'pending_action.status') === 'pending')
            ->pluck('id');

        $errors = [];
        foreach ($ids as $id) {
            $created = false;
            $failure = null;
            try {
                $this->runConfirmation($conversation, $id, $created, $failure);
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $failure = collect($exception->errors())->flatten()->first();
            }
            if (! $created && $failure) {
                $errors[] = $failure;
            }
        }

        // Counted afterwards: an item confirmed early as another's dependency
        // reports "already handled" in the loop but was saved all the same.
        $saved = $conversation->messages()->whereIn('id', $ids)->get()
            ->filter(fn (AssistantMessage $m) => data_get($m->metadata, 'pending_action.status') === 'confirmed')->count();

        $notification = Notification::make()->title($saved . ' مورد ثبت شد.');
        if ($errors) {
            $notification->body(count($errors) . ' مورد ثبت نشد: ' . implode('، ', array_slice($errors, 0, 3)))->warning();
        } else {
            $notification->success();
        }
        $notification->send();
    }

    protected function runConfirmation(AssistantConversation $conversation, int $messageId, bool &$created, ?string &$failure, int $depth = 0): void
    {
        DB::transaction(function () use ($conversation, $messageId, &$created, &$failure, $depth) {
            $pendingMessage = $conversation->messages()
                ->where('role', 'assistant')
                ->whereKey($messageId)
                ->lockForUpdate()
                ->firstOrFail();

            $metadata = $pendingMessage->metadata ?? [];
            $pending = $metadata['pending_action'] ?? null;

            // The row lock and this second status check prevent double submission.
            if (! is_array($pending) || ($pending['status'] ?? null) !== 'pending') {
                return;
            }

            $payload = $pending['payload'] ?? [];
            $type = $pending['type'] ?? null;

            if (! in_array($type, ['task', 'reminder', 'client', 'project', 'transaction', 'task_update', 'reminder_update', 'followup'], true) || ! is_array($payload)) {
                $failure = 'اطلاعات این پیشنهاد معتبر نیست. لطفاً دوباره آن را از دستیار درخواست کن.';
                return;
            }

            [$payload, $refError] = $this->resolveRefs($conversation, $payload, $depth);
            if ($refError) {
                $failure = $refError;
                return;
            }

            if (in_array($type, ['task', 'reminder', 'project', 'transaction'], true)) {
                [$payload, $relationError] = $this->normalizeActionRelations($payload, $type);
            } else { $relationError = null; }
            if ($relationError) {
                $failure = $relationError;
                return;
            }

            if ($type === 'task') {
                $validated = Validator::make($payload, [
                    'title' => ['required', 'string', 'max:255'],
                    'description' => ['nullable', 'string', 'max:3000'],
                    'priority' => ['required', 'in:low,normal,high,urgent'],
                    'due_at' => ['nullable', 'date'],
                    'client_id' => ['nullable', 'integer', 'exists:clients,id'],
                    'work_project_id' => ['nullable', 'integer', 'exists:work_projects,id'],
                ])->validate();

                $record = WorkTask::create([
                    ...$validated,
                    'status' => 'todo',
                    'due_at' => filled($validated['due_at'] ?? null) ? Carbon::parse($validated['due_at'])->setTimezone(config('app.timezone')) : null,
                    'created_by' => auth()->id(),
                ]);
                $label = 'وظیفه';
            } elseif ($type === 'reminder') {
                $validated = Validator::make($payload, [
                    'title' => ['required', 'string', 'max:255'],
                    'description' => ['nullable', 'string', 'max:3000'],
                    'remind_at' => ['required', 'date', 'after:now'],
                    'client_id' => ['nullable', 'integer', 'exists:clients,id'],
                    'work_project_id' => ['nullable', 'integer', 'exists:work_projects,id'],
                    'work_task_id' => ['nullable', 'integer', 'exists:work_tasks,id'],
                ])->validate();

                $record = WorkReminder::create([
                    ...$validated,
                    'remind_at' => Carbon::parse($validated['remind_at'])->setTimezone(config('app.timezone')),
                    'created_by' => auth()->id(),
                ]);
                $label = 'یادآوری';
            } elseif ($type === 'task_update') {
                $validated = Validator::make($payload, [
                    'task_id' => ['required', 'integer', 'exists:work_tasks,id'], 'title' => ['sometimes', 'required', 'string', 'max:255'],
                    'description' => ['sometimes', 'nullable', 'string', 'max:3000'], 'priority' => ['sometimes', 'required', 'in:low,normal,high,urgent'],
                    'status' => ['sometimes', 'required', 'in:todo,doing,done,cancelled'], 'due_at' => ['sometimes', 'nullable', 'date'],
                ])->validate();
                if (count(array_diff(array_keys($validated), ['task_id'])) === 0) { $failure = 'برای ویرایش وظیفه، حداقل یک فیلد جدید لازم است.'; return; }
                $record = WorkTask::query()->lockForUpdate()->findOrFail($validated['task_id']);
                unset($validated['task_id']);
                if (array_key_exists('due_at', $validated) && filled($validated['due_at'])) $validated['due_at'] = Carbon::parse($validated['due_at'])->setTimezone(config('app.timezone'));
                if (($validated['status'] ?? null) === 'done') $validated['completed_at'] = now();
                elseif (($validated['status'] ?? null) !== null) $validated['completed_at'] = null;
                $record->update($validated);
                $label = 'ویرایش وظیفه';
            } elseif ($type === 'reminder_update') {
                $validated = Validator::make($payload, [
                    'reminder_id' => ['required', 'integer', 'exists:work_reminders,id'], 'title' => ['sometimes', 'required', 'string', 'max:255'],
                    'description' => ['sometimes', 'nullable', 'string', 'max:3000'], 'remind_at' => ['sometimes', 'required', 'date', 'after:now'],
                    'completed' => ['sometimes', 'boolean'],
                ])->validate();
                if (count(array_diff(array_keys($validated), ['reminder_id'])) === 0) { $failure = 'برای ویرایش یادآوری، حداقل یک فیلد جدید لازم است.'; return; }
                $record = WorkReminder::query()->lockForUpdate()->findOrFail($validated['reminder_id']);
                unset($validated['reminder_id']);
                if (array_key_exists('completed', $validated)) {
                    $validated['completed_at'] = $validated['completed'] ? ($record->completed_at ?? now()) : null;
                    unset($validated['completed']);
                }
                if (array_key_exists('remind_at', $validated)) {
                    $validated['remind_at'] = Carbon::parse($validated['remind_at'])->setTimezone(config('app.timezone'));
                    $validated['notified_at'] = null;
                }
                $record->update($validated);
                $label = 'ویرایش یادآوری';
            } elseif ($type === 'followup') {
                if (! Client::followupTracking()) {
                    $failure = 'ثبت پیگیری هنوز فعال نیست؛ اول مایگریشن‌ها را از صفحه‌ی «به‌روزرسانی دیتابیس» اجرا کن.';
                    return;
                }
                // client_ref was turned into client_id by resolveRefs() above.
                $validated = Validator::make($payload, [
                    'client_id' => ['required', 'integer', 'exists:clients,id'], 'channel' => ['required', 'in:call,message,meeting,other'],
                    'note' => ['nullable', 'string', 'max:3000'], 'next_followup_date' => ['nullable', 'date'], 'waiting_on' => ['nullable', 'in:us,client'],
                ])->validate();
                $record = \App\Models\ClientFollowup::create([
                    'client_id' => $validated['client_id'], 'channel' => $validated['channel'], 'note' => $validated['note'] ?? null,
                    'next_followup_at' => $validated['next_followup_date'] ?? null, 'waiting_on' => $validated['waiting_on'] ?? null,
                    'contacted_at' => now(), 'created_by' => auth()->id(),
                ]);
                $label = 'پیگیری مشتری';
            } elseif ($type === 'client') {
                $validated = Validator::make($payload, [
                    'name' => ['required', 'string', 'max:255'], 'company' => ['nullable', 'string', 'max:255'],
                    'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:255'],
                    'source' => ['nullable', 'string', 'max:100'], 'status' => ['required', 'in:lead,active,inactive'], 'notes' => ['nullable', 'string', 'max:3000'],
                ])->validate();
                $record = Client::create([...$validated, 'created_by' => auth()->id()]);
                $label = 'مشتری';
            } elseif ($type === 'project') {
                $validated = Validator::make($payload, [
                    'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:3000'],
                    'client_id' => ['nullable', 'integer', 'exists:clients,id'], 'status' => ['required', 'in:planning,active,on_hold,completed,cancelled'],
                    'progress' => ['required', 'integer', 'between:0,100'], 'budget' => ['nullable', 'integer', 'min:0'],
                    'paid_amount' => ['nullable', 'integer', 'min:0'], 'start_date' => ['nullable', 'date'],
                    'due_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'notes' => ['nullable', 'string', 'max:3000'],
                ])->validate();
                // Received money comes from transactions (WorkTransaction::booted), never typed.
                $validated['paid_amount'] = 0;
                $record = WorkProject::create([...$validated, 'created_by' => auth()->id()]);
                $label = 'پروژه';
            } elseif ($type === 'transaction') {
                $validated = Validator::make($payload, [
                    'title' => ['required', 'string', 'max:255'], 'type' => ['required', 'in:income,expense'],
                    'amount' => ['required', 'integer', 'min:1'], 'transaction_date' => ['required', 'date'],
                    'status' => ['required', 'in:paid,pending'], 'client_id' => ['nullable', 'integer', 'exists:clients,id'],
                    'work_project_id' => ['nullable', 'integer', 'exists:work_projects,id'], 'notes' => ['nullable', 'string', 'max:3000'],
                ])->validate();
                $record = WorkTransaction::create([...$validated, 'transaction_date' => Carbon::parse($validated['transaction_date'])->toDateString(), 'created_by' => auth()->id()]);
                $label = 'تراکنش مالی';
            } else {
                throw new RuntimeException('نوع عملیات معتبر نیست.');
            }

            $pending['status'] = 'confirmed';
            $pending['record_id'] = $record->getKey();
            $metadata['pending_action'] = $pending;
            $pendingMessage->update(['metadata' => $metadata]);

            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $label . ' با موفقیت ثبت شد. شناسه: ' . $record->getKey(),
            ]);

            $created = true;
        });
    }

    public function cancelPendingAction(int $messageId): void
    {
        $conversation = $this->conversation();
        $cancelled = false;

        DB::transaction(function () use ($conversation, $messageId, &$cancelled): void {
            $pendingMessage = $conversation->messages()
                ->where('role', 'assistant')
                ->whereKey($messageId)
                ->lockForUpdate()
                ->firstOrFail();

            $metadata = $pendingMessage->metadata ?? [];
            $pending = $metadata['pending_action'] ?? null;
            if (! is_array($pending) || ($pending['status'] ?? null) !== 'pending') {
                return;
            }

            $pending['status'] = 'cancelled';
            $metadata['pending_action'] = $pending;
            $pendingMessage->update(['metadata' => $metadata]);

            AssistantMessage::create([
                'assistant_conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => 'باشه، این مورد ثبت نشد. هر زمان خواستی می‌تونیم با اطلاعات جدید دوباره آماده‌اش کنیم.',
            ]);

            $cancelled = true;
        });

        if (! $cancelled) {
            Notification::make()->title('این پیشنهاد قبلاً بررسی شده است.')->warning()->send();
        }
    }

    /**
     * Keep optional client, project and task links consistent, both when the
     * preview is created and again when the user confirms it.
     *
     * @return array{0: array, 1: ?string}
     */
    protected function normalizeActionRelations(array $payload, string $type): array
    {
        $clientId = $payload['client_id'] ?? null;
        $projectId = $payload['work_project_id'] ?? null;

        // A reminder linked to a task inherits that task's client and project.
        // Explicit links must never contradict the selected task.
        if ($type === 'reminder' && ! empty($payload['work_task_id'])) {
            $task = WorkTask::query()->find($payload['work_task_id']);
            if (! $task) {
                return [$payload, 'وظیفه‌ی مرتبط دیگر وجود ندارد. لطفاً وظیفه را دوباره انتخاب کن.'];
            }

            if ($task->client_id && $clientId && (int) $clientId !== (int) $task->client_id) {
                return [$payload, 'مشتری یادآوری با مشتری وظیفه‌ی مرتبط هم‌خوانی ندارد.'];
            }

            if ($task->work_project_id && $projectId && (int) $projectId !== (int) $task->work_project_id) {
                return [$payload, 'پروژه‌ی یادآوری با پروژه‌ی وظیفه‌ی مرتبط هم‌خوانی ندارد.'];
            }

            $clientId = $clientId ?: $task->client_id;
            $projectId = $projectId ?: $task->work_project_id;
        }

        if ($projectId) {
            $project = WorkProject::query()->find($projectId);
            if (! $project) {
                return [$payload, 'پروژه‌ی انتخاب‌شده دیگر وجود ندارد. لطفاً پروژه را دوباره انتخاب کن.'];
            }

            if ($project->client_id && $clientId && (int) $clientId !== (int) $project->client_id) {
                return [$payload, 'مشتری انتخاب‌شده با مشتری ثبت‌شده برای این پروژه هم‌خوانی ندارد.'];
            }

            $clientId = $clientId ?: $project->client_id;
        }

        if ($clientId) {
            $payload['client_id'] = $clientId;
        }

        if ($projectId) {
            $payload['work_project_id'] = $projectId;
        }

        return [$payload, null];
    }

    protected function assistantTools(): array
    {
        $tools = [
            ['type' => 'function', 'function' => [
                'name' => 'create_work_task',
                'description' => 'Prepare a new work task for the user to review. Call it as soon as the request is clear, without asking the user to confirm first: the application shows a confirm button itself. Never claim it was saved.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Short task title'],
                        'description' => ['type' => 'string', 'description' => 'Optional details'],
                        'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high', 'urgent']],
                        'due_at' => ['type' => 'string', 'description' => 'Optional. Tehran local time exactly as the user said it, format YYYY-MM-DD HH:MM, no timezone or offset'],
                        'client_id' => ['type' => 'integer', 'description' => 'Optional existing client ID from supplied context'],
                        'work_project_id' => ['type' => 'integer', 'description' => 'Optional existing project ID from supplied context'],
                    ],
                    'required' => ['title', 'priority'],
                    'additionalProperties' => false,
                ],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'create_work_reminder',
                'description' => 'Prepare a new reminder for the user to review. Call it as soon as the request is clear, without asking the user to confirm first: the application shows a confirm button itself. Never claim it was saved.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Short reminder title'],
                        'description' => ['type' => 'string', 'description' => 'Optional details'],
                        'remind_at' => ['type' => 'string', 'description' => 'Tehran local time exactly as the user said it, format YYYY-MM-DD HH:MM, no timezone or offset'],
                        'client_id' => ['type' => 'integer', 'description' => 'Optional existing client ID from supplied context'],
                        'work_project_id' => ['type' => 'integer', 'description' => 'Optional existing project ID from supplied context'],
                        'work_task_id' => ['type' => 'integer', 'description' => 'Optional existing task ID from supplied context'],
                    ],
                    'required' => ['title', 'remind_at'],
                    'additionalProperties' => false,
                ],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'update_work_task',
                'description' => 'Prepare edits to an existing task. Use only task IDs from the supplied context and include only fields the user asked to change.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'task_id' => ['type' => 'integer'], 'title' => ['type' => 'string'], 'description' => ['type' => 'string'],
                    'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high', 'urgent']],
                    'status' => ['type' => 'string', 'enum' => ['todo', 'doing', 'done', 'cancelled']], 'due_at' => ['type' => 'string', 'description' => 'Tehran local time, YYYY-MM-DD HH:MM, no offset'],
                ], 'required' => ['task_id'], 'additionalProperties' => false],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'update_work_reminder',
                'description' => 'Prepare edits to an existing reminder. Use only reminder IDs from the supplied context.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'reminder_id' => ['type' => 'integer'], 'title' => ['type' => 'string'], 'description' => ['type' => 'string'],
                    'remind_at' => ['type' => 'string', 'description' => 'Tehran local time, YYYY-MM-DD HH:MM, no offset'],
                    'completed' => ['type' => 'boolean', 'description' => 'true to mark the reminder done, false to reopen it'],
                ], 'required' => ['reminder_id'], 'additionalProperties' => false],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'create_client',
                'description' => 'Prepare a new client record for explicit user review and confirmation.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'name' => ['type' => 'string'], 'company' => ['type' => 'string'], 'phone' => ['type' => 'string'],
                    'source' => ['type' => 'string'],
                    'status' => ['type' => 'string', 'enum' => ['lead', 'active', 'inactive']], 'notes' => ['type' => 'string'],
                ], 'required' => ['name', 'status'], 'additionalProperties' => false],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'create_work_project',
                'description' => 'Prepare a project record for review. Use only client IDs from the supplied context.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'title' => ['type' => 'string'], 'description' => ['type' => 'string'], 'client_id' => ['type' => 'integer'],
                    'status' => ['type' => 'string', 'enum' => ['planning', 'active', 'on_hold', 'completed', 'cancelled']],
                    'progress' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100], 'budget' => ['type' => 'integer', 'minimum' => 0],
                    'paid_amount' => ['type' => 'integer', 'minimum' => 0, 'description' => 'Leave out: the received amount is the sum of the project income transactions. Record a payment with create_work_transaction (project_ref / work_project_id) instead.'], 'start_date' => ['type' => 'string', 'description' => 'Gregorian date YYYY-MM-DD'],
                    'due_date' => ['type' => 'string', 'description' => 'Gregorian date YYYY-MM-DD'], 'notes' => ['type' => 'string'],
                ], 'required' => ['title', 'status', 'progress'], 'additionalProperties' => false],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'create_work_transaction',
                'description' => 'Prepare an income or expense transaction for review; amount is a positive integer in Toman.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'title' => ['type' => 'string'], 'type' => ['type' => 'string', 'enum' => ['income', 'expense']],
                    'amount' => ['type' => 'integer', 'minimum' => 1], 'transaction_date' => ['type' => 'string', 'description' => 'Gregorian date YYYY-MM-DD'],
                    'status' => ['type' => 'string', 'enum' => ['paid', 'pending']], 'client_id' => ['type' => 'integer'],
                    'work_project_id' => ['type' => 'integer'], 'notes' => ['type' => 'string'],
                ], 'required' => ['title', 'type', 'amount', 'transaction_date', 'status'], 'additionalProperties' => false],
            ]],
        ];

        // A contact with a client (morning report, phase 3).
        $tools[] = ['type' => 'function', 'function' => [
            'name' => 'log_client_followup',
            'description' => 'Record that the owner contacted a client (call, message, meeting), with an optional next follow-up date. Use when the owner says they talked to / messaged / met a client. Call it right away; the application asks for confirmation.',
            'parameters' => ['type' => 'object', 'properties' => [
                'client_id' => ['type' => 'integer', 'description' => 'Existing client ID from the supplied context'],
                'client_ref' => ['type' => 'string', 'description' => 'Client name when the ID is not known, or a client created in this same reply'],
                'channel' => ['type' => 'string', 'enum' => ['call', 'message', 'meeting', 'other']],
                'note' => ['type' => 'string', 'description' => 'Short summary of what was said or agreed'],
                'next_followup_date' => ['type' => 'string', 'description' => 'Gregorian date YYYY-MM-DD of the next follow-up, if one was agreed'],
                'waiting_on' => ['type' => 'string', 'enum' => ['us', 'client'], 'description' => 'us = the client waits for our answer/action; client = we wait for theirs'],
            ], 'required' => ['channel'], 'additionalProperties' => false],
        ]];

        // Links to items proposed in this same reply, which have no id yet.
        $ref = ['type' => 'string', 'description' => 'Short label naming this new item (e.g. the client name), so other items in this reply can link to it via *_ref'];
        $link = fn (string $what) => ['type' => 'string', 'description' => "The ref of a {$what} created in this same reply; use instead of the id when it is new"];
        $extra = [
            'create_client' => ['ref' => $ref],
            'create_work_project' => ['ref' => $ref, 'client_ref' => $link('client')],
            'create_work_task' => ['ref' => $ref, 'client_ref' => $link('client'), 'project_ref' => $link('project')],
            'create_work_reminder' => ['client_ref' => $link('client'), 'project_ref' => $link('project'), 'task_ref' => $link('task')],
            'create_work_transaction' => ['client_ref' => $link('client'), 'project_ref' => $link('project')],
        ];
        foreach ($tools as &$tool) {
            $name = $tool['function']['name'];
            if (isset($extra[$name])) {
                $tool['function']['parameters']['properties'] += $extra[$name];
            }
        }
        unset($tool);

        return $tools;
    }

    protected function conversation(): AssistantConversation
    {
        if ($this->conversationId) {
            return AssistantConversation::query()->where('user_id', auth()->id())->findOrFail($this->conversationId);
        }

        $conversation = AssistantConversation::create(['user_id' => auth()->id(), 'title' => 'گفتگوی جدید']);
        $this->conversationId = $conversation->id;
        return $conversation;
    }

    protected function searchRecords(string $query): array
    {
        $tokens = preg_split('/\\s+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stopWords = ['لطفا', 'لطفاً', 'میشه', 'میشه؟', 'پیدا', 'جستجو', 'بکن', 'کن', 'برای', 'درباره', 'کدام', 'کدوم', 'همه', 'لیست', 'نمایش', 'بده', 'بهم', 'من', 'را', 'رو', 'از', 'در', 'با', 'و', 'به'];
        $tokens = array_values(array_unique(array_filter($tokens, fn ($token) => mb_strlen($token) >= 2 && ! in_array(mb_strtolower($token), $stopWords, true))));
        $tokens = array_slice($tokens, 0, 6);

        if ($tokens === []) {
            return [];
        }

        $match = function ($builder, array $columns) use ($tokens): void {
            $builder->where(function ($nested) use ($columns, $tokens) {
                foreach ($tokens as $token) {
                    $term = '%' . addcslashes($token, '%_\\\\') . '%';
                    foreach ($columns as $column) {
                        $nested->orWhere($column, 'like', $term);
                    }
                }
            });
        };

        $clients = Client::query();
        $match($clients, ['name', 'company', 'phone', 'email']);
        $projects = WorkProject::query()->with('client:id,name');
        $match($projects, ['title', 'description']);
        $tasks = WorkTask::query()->with(['client:id,name', 'project:id,title']);
        $match($tasks, ['title', 'description']);
        $reminders = WorkReminder::query();
        $match($reminders, ['title', 'description']);
        $transactions = WorkTransaction::query();
        $match($transactions, ['title', 'notes']);

        return [
            'clients' => $clients->latest()->limit(8)->get(['id', 'name', 'company', 'phone', 'email', 'status']),
            'projects' => $projects->latest()->limit(8)->get(['id', 'client_id', 'title', 'status', 'due_date']),
            'tasks' => $tasks->latest()->limit(8)->get(['id', 'client_id', 'work_project_id', 'title', 'status', 'priority', 'due_at'])
                ->map(fn (WorkTask $t) => [...$t->only(['id', 'client_id', 'work_project_id', 'title', 'status', 'priority']), 'due_at_tehran' => $this->localTime($t->due_at)]),
            'reminders' => $reminders->latest()->limit(8)->get(['id', 'title', 'remind_at', 'completed_at'])
                ->map(fn (WorkReminder $r) => ['id' => $r->id, 'title' => $r->title, 'remind_at_tehran' => $this->localTime($r->remind_at), 'done' => (bool) $r->completed_at]),
            'transactions' => $transactions->latest()->limit(8)->get(['id', 'title', 'type', 'amount', 'transaction_date', 'status']),
        ];
    }

    /**
     * Today's stored morning report, compacted, so the chat can answer
     * "why is this first?" from the same numbers the report page shows. Only
     * read here — the chat never builds a report.
     */
    protected function morningReportContext(): ?array
    {
        if (! \App\Support\ExecutiveReport\MorningReportService::available()) {
            return null;
        }

        $report = app(\App\Support\ExecutiveReport\MorningReportService::class)
            ->find(now(\App\Support\LocalizedDate::displayTimezone())->toDateString());
        if (! $report) {
            return null;
        }

        $context = app(\App\Support\ExecutiveReport\AIExecutiveAnalysisService::class)->context($report->data);
        $context['generated_at'] = \App\Support\LocalizedDate::toJalaliDateTime($report->generated_at);
        $context['manager_note'] = $report->ai_status === 'ok' ? mb_substr((string) $report->ai_analysis, 0, 2500) : null;

        return $context;
    }

    protected function systemPrompt(string $userQuery = ''): string
    {
        // Times go to the model as Tehran Jalali text: raw UTC ISO strings
        // made it quote times 3.5 hours off and in the Gregorian calendar.
        //
        // Kept small on purpose: everything here is sent with every message,
        // and its size is what makes a reply slow (and costly). Older or
        // detailed records still reach the model through
        // search_results_for_latest_user_message when the owner names them.
        $tasks = WorkTask::query()->whereIn('status', ['todo', 'doing'])->orderBy('due_at')->limit(20)
            ->get(['id', 'client_id', 'work_project_id', 'title', 'status', 'priority', 'due_at'])
            ->map(fn (WorkTask $t) => [...$t->only(['id', 'client_id', 'work_project_id', 'title', 'status', 'priority']), 'due_at_tehran' => $this->localTime($t->due_at)]);
        $projects = WorkProject::query()->whereNotIn('status', ['completed', 'cancelled'])->latest()->limit(20)
            ->get(['id', 'client_id', 'title', 'status', 'progress', 'due_date', 'budget', 'paid_amount'])
            ->map(fn (WorkProject $p) => [...$p->only(['id', 'client_id', 'title', 'status', 'progress', 'budget', 'paid_amount']), 'due_date_jalali' => \App\Support\LocalizedDate::toJalali($p->due_date)]);
        $reminders = WorkReminder::query()->whereNull('completed_at')->where('remind_at', '>=', now()->subDays(7))->orderBy('remind_at')->limit(15)
            ->get(['id', 'title', 'remind_at'])
            ->map(fn (WorkReminder $r) => ['id' => $r->id, 'title' => $r->title, 'remind_at_tehran' => $this->localTime($r->remind_at)]);
        [$monthStart, $monthEnd] = \App\Support\JalaliDate::currentMonthRange();
        $tehranNow = now(\App\Support\LocalizedDate::displayTimezone());
        // Phone/email only come through search results, when asked for.
        $clients = Client::query()->latest()->limit(30)->get(['id', 'name', 'company', 'status']);
        $transactions = WorkTransaction::query()->latest('transaction_date')->limit(15)
            ->get(['id', 'client_id', 'work_project_id', 'type', 'title', 'amount', 'transaction_date', 'status'])
            ->map(fn (WorkTransaction $t) => [...$t->only(['id', 'client_id', 'work_project_id', 'type', 'title', 'amount', 'status']), 'date_jalali' => \App\Support\LocalizedDate::toJalali($t->transaction_date)]);
        $receivables = WorkTransaction::query()->where('type', 'income')->where('status', 'pending')->sum('amount');
        $pendingExpenses = WorkTransaction::query()->where('type', 'expense')->where('status', 'pending')->sum('amount');
        $monthIncome = WorkTransaction::query()->where('type', 'income')->where('status', 'paid')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])->sum('amount');
        $monthExpenses = WorkTransaction::query()->where('type', 'expense')->where('status', 'paid')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])->sum('amount');
        $overdueTasks = WorkTask::query()->whereIn('status', ['todo', 'doing'])->whereNotNull('due_at')
            ->where('due_at', '<', now())->count();
        $allTimeIncome = WorkTransaction::query()->where('type', 'income')->where('status', 'paid')->sum('amount');
        $allTimeExpenses = WorkTransaction::query()->where('type', 'expense')->where('status', 'paid')->sum('amount');
        $monthlyTransactions = WorkTransaction::query()->where('status', 'paid')
            ->whereBetween('transaction_date', [now()->subMonths(11)->startOfMonth(), now()->endOfMonth()])
            ->get(['type', 'amount', 'transaction_date']);
        // Keyed by Jalali month (e.g. "1405-08"), like everything the owner sees.
        $monthlyFinancials = $monthlyTransactions->groupBy(fn ($item) => vsprintf('%04d-%02d', array_slice(\App\Support\JalaliDate::convert($item->transaction_date), 0, 2)))
            ->map(fn ($items, $month) => [
                'month' => $month,
                'income' => (int) $items->where('type', 'income')->sum('amount'),
                'expenses' => (int) $items->where('type', 'expense')->sum('amount'),
            ])->values();

        return 'تو دستیار مدیریتی شخصی صاحب کسب‌وکار بامبو وب هستی. فارسی، صمیمی، دقیق و کاربردی جواب بده. '
            . 'کاربر در ایران است. زمان فعلی به وقت تهران: ' . $tehranNow->toIso8601String()
            . ' (تاریخ شمسی: ' . $this->localTime(now()) . '، روز هفته: ' . \App\Support\LocalizedDate::format($tehranNow, 'fa', 'EEEE', \App\Support\LocalizedDate::displayTimezone()) . '). '
            . 'هر ساعتی که کاربر می‌گوید به وقت تهران است. در ورودی ابزارها تاریخ را میلادی و ساعت را دقیقاً همانی که کاربر گفت بنویس، به شکل YYYY-MM-DD HH:MM و بدون منطقه‌ی زمانی یا offset؛ هیچ تبدیل ساعتی انجام نده (مثلاً «فردا ۱۰ صبح» = '
            . $tehranNow->copy()->addDay()->format('Y-m-d') . ' 10:00، «امروز ۵ عصر» = ' . $tehranNow->format('Y-m-d') . ' 17:00). '
            . 'در پاسخ به کاربر تاریخ‌ها را شمسی بگو. «این ماه» یعنی ماه شمسی جاری. '
            . 'اگر کاربر خواست چیزی ثبت یا ویرایش شود (وظیفه، یادآوری، مشتری، پروژه، تراکنش)، همان لحظه ابزار مناسب را فراخوانی کن. '
            . 'اگر چند مورد را با هم خواست، برای هر مورد یک فراخوانی جدا در همین پاسخ انجام بده (چند tool call هم‌زمان)؛ محدودیتی در تعداد نیست. '
            . 'موردی که در همین پاسخ تازه ساخته می‌شود هنوز شناسه ندارد: به آن یک ref کوتاه بده (مثلاً نام مشتری) و موردهای وابسته را با client_ref / project_ref / task_ref به همان ref وصل کن، نه با client_id. برنامه هنگام تأیید آن‌ها را خودکار به هم وصل می‌کند. '
            . 'هرگز در متن نپرس «ثبت کنم؟» یا «تأیید می‌کنی؟» و خلاصه‌ی اطلاعات را برای تأیید ننویس: برنامه خودش پیش‌نمایش را با دکمه‌ی «تأیید و ثبت» نشان می‌دهد و پرسیدن تو یک مرحله‌ی اضافه است. '
            . 'فقط وقتی سؤال بپرس که اطلاعات ضروری واقعاً نامشخص است (مثلاً یادآوری بدون هیچ روز یا ساعتی، یا مبلغ تراکنش)؛ فیلدهای اختیاری را نپرس و حذف کن، و اولویت/وضعیت پیش‌فرض بگذار. '
            . 'برای تاریخ و ساعت، گفته کاربر را با زمان فعلی تطبیق بده. '
            . 'برای شناسه‌های مشتری، پروژه و وظیفه فقط از اطلاعات JSON زیر استفاده کن؛ شناسه نساز یا حدس نزن. اگر ارتباطی مشخص نیست، فیلد اختیاری را حذف کن. '
            . 'برای اولویت وظیفه در نبود اولویت مشخص normal بگذار. حذف و پرداخت از طریق گفتگو در دسترس نیست؛ کاربر را به بخش مربوط در پنل راهنمایی کن. '
            . 'برای ویرایش وظیفه یا یادآوری هم فقط پیش‌نویس تهیه کن؛ شناسه را فقط از داده‌های JSON بردار و هیچ فیلدی را که کاربر درخواست نکرده تغییر نده. '
            . 'برای ساخت مشتری، پروژه یا تراکنش نیز فقط پیش‌نویس تهیه کن و ثبت نهایی را به تأیید برنامه واگذار کن. برای تراکنش مبلغ را به تومان و عدد صحیح مثبت بگیر؛ مبلغ دریافت‌شده‌ی پروژه را هرگز مستقیم ننویس: هر دریافتی را به‌صورت تراکنش دریافتی با پروژه‌ی مربوط (work_project_id یا project_ref) ثبت کن تا خودکار در پروژه جمع شود. '
            . 'برای جستجوی پیام فعلی، ابتدا از بخش search_results_for_latest_user_message استفاده کن که نتیجه‌ی جستجوی پایگاه داده است؛ شناسه‌ها و مشخصات را از همان نتایج نقل کن و نتیجه‌ای را حدس نزن. ' 
            . 'اگر کاربر جستجو خواست، فقط در داده‌های JSON موجود جستجو کن و شناسه، نام یا وضعیت را دقیق ذکر کن؛ اگر موردی در داده‌های محدودشده نیست، صریح بگو که در نتایج اخیر پیدا نشد. برای گزارش مالی، بازه زمانی، تفکیک دریافتی/هزینه و وضعیت پرداخت را روشن کن و از financial_summary و last_12_months استفاده کن؛ اگر بازه خارج از ۱۲ ماه اخیر یا جزئیات فراتر از داده‌های ارائه‌شده خواسته شد، محدودیت را شفاف بگو و عدد نساز. '
            . 'وقتی کاربر گفت با مشتری‌ای تماس گرفته، پیام داده یا جلسه داشته، با log_client_followup ثبتش کن (خلاصه‌ی حرف‌ها در note، و اگر قرار پیگیری بعدی گذاشته شد next_followup_date). '
            . 'بخش morning_report گزارش صبحگاهی امروز است (اولویت‌ها با دلیلشان، اعداد مالی هفته، پروژه‌ها و مشتریان نیازمند توجه، و تحلیل مدیر هوشمند). '
            . 'وقتی کاربر درباره‌ی برنامه‌ی امروز، اولویت‌ها، «چرا این مورد اول است»، «چه چیزی را به فردا موکول کنم» یا وضعیت مالی هفته پرسید، به همین گزارش ارجاع بده و دلیل را از فیلد reason همان مورد بگو؛ اگر گزارش امروز وجود ندارد، بگو از صفحه‌ی «گزارش صبحگاهی» ساخته شود. '
            . 'هیچ کاری را انجام‌شده ادعا نکن مگر اینکه برنامه پس از تأیید صریح، موفقیت را اعلام کند. اطلاعات فعلی سامانه (JSON): '
            . json_encode([
                'tasks' => $tasks,
                'projects' => $projects,
                'reminders' => $reminders,
                'clients' => $clients,
                'transactions' => $transactions,
                'financial_summary' => [
                    'month_income_paid' => $monthIncome,
                    'month_expenses_paid' => $monthExpenses,
                    'pending_receivables' => $receivables,
                    // Everything clients owe: contract balances + pending income outside contracts.
                    'owed_by_clients' => \App\Support\Receivables::summary(),
                    'pending_expenses' => $pendingExpenses,
                    'all_time_paid_income' => $allTimeIncome,
                    'all_time_paid_expenses' => $allTimeExpenses,
                    'last_12_months' => $monthlyFinancials,
                ],
                'overdue_tasks_count' => $overdueTasks,
                'search_results_for_latest_user_message' => $this->searchRecords($userQuery),
                'morning_report' => $this->morningReportContext(),
            ], JSON_UNESCAPED_UNICODE);
    }

    protected function getViewData(): array
    {
        $conversation = $this->conversationId
            ? AssistantConversation::query()->where('user_id', auth()->id())->with('messages')->find($this->conversationId)
            : null;

        return ['messages' => $conversation?->messages ?? collect(), 'hasApiKey' => filled(config('services.openai.key'))];
    }
}
