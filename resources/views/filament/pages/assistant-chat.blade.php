{{--
    Styles: public/css/work-manager.css (wm-* classes).
    Behaviour: public/js/assistant-chat.js (scroll, composer keys, microphone).
--}}
@php
    use App\Support\LocalizedDate;
    $actionInfo = [
        'task' => ['ثبت وظیفه', 'heroicon-o-clipboard-document-check', 'wm-tone-info'],
        'reminder' => ['ثبت یادآوری', 'heroicon-o-bell', 'wm-tone-warning'],
        'client' => ['ثبت مشتری', 'heroicon-o-user-plus', 'wm-tone-success'],
        'project' => ['ثبت پروژه', 'heroicon-o-briefcase', 'wm-tone-info'],
        'transaction' => ['ثبت تراکنش مالی', 'heroicon-o-banknotes', 'wm-tone-success'],
        'task_update' => ['ویرایش وظیفه', 'heroicon-o-pencil-square', 'wm-tone-info'],
        'reminder_update' => ['ویرایش یادآوری', 'heroicon-o-pencil-square', 'wm-tone-warning'],
        'followup' => ['ثبت پیگیری مشتری', 'heroicon-o-chat-bubble-left-right', 'wm-tone-success'],
    ];
    $suggestions = [
        'امروز چه کارهایی دارم؟',
        'کدوم پروژه‌ها به مهلت تحویل نزدیکن؟',
        'فردا ساعت ۱۰ یادم بنداز به مشتری زنگ بزنم',
        'این ماه چقدر دریافتی داشتم؟',
    ];
    // The preview text starts with "پیشنهاد … را آماده کردم:" and ends with the
    // confirmation question; the card shows both as its header and buttons.
    $previewBody = function (string $content) {
        $lines = explode("\n", $content);
        if (str_starts_with($lines[0] ?? '', 'پیشنهاد')) array_shift($lines);
        $lines = array_filter($lines, fn ($l) => ! str_contains($l, 'تأیید می‌کنی؟'));

        return trim(implode("\n", $lines));
    };
    $pendingCount = $messages->filter(fn ($m) => ($m->metadata['pending_action']['status'] ?? null) === 'pending')->count();
@endphp

<x-filament-panels::page>
    <section class="wm-card wm-chat">
        <div class="wm-chat-head">
            <div class="wm-chat-who">
                <span class="wm-avatar"><x-heroicon-o-sparkles /></span>
                <div>
                    <b>دستیار هوشمند بامبو وب</b>
                    @if ($hasApiKey)
                        <small>آماده · مشتری‌ها، پروژه‌ها، کارها و حساب‌ها رو می‌شناسه</small>
                    @else
                        <small class="is-off">اتصال هوش مصنوعی روی سرور تنظیم نشده (OPENAI_API_KEY)</small>
                    @endif
                </div>
            </div>
            <button type="button" class="wm-btn" wire:click="startNewConversation"><x-heroicon-o-plus /> گفتگوی جدید</button>
        </div>

        <div class="wm-chat-body" x-data="assistantScroll">
            @forelse ($messages as $item)
                @php
                    $pending = $item->metadata['pending_action'] ?? null;
                    $at = LocalizedDate::toJalaliDateTime($item->created_at, 'HH:mm');
                @endphp

                @if ($item->role === 'assistant' && is_array($pending))
                    @php [$label, $icon, $tone] = $actionInfo[$pending['type'] ?? ''] ?? ['پیشنهاد', 'heroicon-o-light-bulb', '']; @endphp
                    <div class="wm-action {{ $tone }}">
                        <div class="wm-action-head">
                            <x-dynamic-component :component="$icon" />
                            <span style="flex:1">{{ $label }}</span>
                            @if (($pending['status'] ?? '') === 'confirmed')
                                <span class="wm-badge wm-tone-success"><x-heroicon-m-check style="width:.9rem;height:.9rem" /> ثبت شد</span>
                            @elseif (($pending['status'] ?? '') === 'cancelled')
                                <span class="wm-badge wm-tone-gray">لغو شد</span>
                            @else
                                <span class="wm-badge wm-tone-warning">منتظر تأیید</span>
                            @endif
                        </div>
                        <div class="wm-action-body">{{ $previewBody($item->content) }}</div>
                        @if (($pending['status'] ?? null) === 'pending')
                            <div class="wm-action-foot">
                                <x-filament::button size="sm" color="success" icon="heroicon-o-check" wire:click="confirmPendingAction({{ $item->id }})" wire:loading.attr="disabled">تأیید و ثبت</x-filament::button>
                                <x-filament::button size="sm" color="gray" outlined icon="heroicon-o-x-mark" wire:click="cancelPendingAction({{ $item->id }})" wire:loading.attr="disabled">انصراف</x-filament::button>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="wm-msg {{ $item->role === 'user' ? 'is-user' : 'is-bot' }}">
                        @if ($item->role === 'user')
                            <span class="wm-avatar is-user"><x-heroicon-o-user /></span>
                        @else
                            <span class="wm-avatar"><x-heroicon-o-sparkles /></span>
                        @endif
                        <div>
                            <div class="wm-bubble">{{ $item->content }}</div>
                            <div class="wm-msg-time">{{ $at }}</div>
                        </div>
                    </div>
                @endif
            @empty
                <div class="wm-welcome">
                    <span class="wm-avatar"><x-heroicon-o-sparkles /></span>
                    <h3>سلام! از کجا شروع کنیم؟</h3>
                    <p>بپرس، یا بگو چی رو ثبت کنم. می‌تونی چند کار رو هم با هم بگی، یا با دکمه‌ی میکروفون حرف بزنی. هر چیزی قبل از ثبت، با یه کلیک تأیید می‌شه.</p>
                    <div class="wm-suggest">
                        @foreach ($suggestions as $s)
                            <button type="button" class="wm-chip" wire:click="$set('message', @js($s))">{{ $s }}</button>
                        @endforeach
                    </div>
                </div>
            @endforelse

            {{-- From the moment a message is sent until generateReply() answers. --}}
            @if ($thinking)
                <div class="wm-msg is-bot">
                    <span class="wm-avatar"><x-heroicon-o-sparkles /></span>
                    <div class="wm-bubble" style="padding:0"><span class="wm-typing"><i></i><i></i><i></i></span></div>
                </div>
            @endif
        </div>

        @if ($pendingCount > 1)
            <div class="wm-pending-bar">
                <span>{{ $pendingCount }} مورد منتظر تأیید است.</span>
                <x-filament::button size="sm" color="success" icon="heroicon-o-check-badge" wire:click="confirmAllPending" wire:loading.attr="disabled">تأیید و ثبت همه</x-filament::button>
            </div>
        @endif

        <form wire:submit="sendMessage" class="wm-composer">
            <div class="wm-composer-box">
                <textarea wire:model="message" rows="1" maxlength="5000"
                    x-data="assistantComposer" x-init="grow()" @input="grow()" @keydown.enter="key($event)"
                    placeholder="پیامت رو بنویس…"></textarea>

                <div x-data="assistantVoice">
                    <button type="button" @click="toggle()" :disabled="state === 'busy'"
                        :class="{ 'is-rec': state === 'recording' }" class="wm-icon-btn"
                        :title="state === 'recording' ? 'پایان ضبط' : (state === 'busy' ? 'در حال تبدیل به متن…' : 'پیام صوتی')">
                        <span x-show="state !== 'busy'"><x-heroicon-o-microphone /></span>
                        <span x-show="state === 'busy'" x-cloak class="wm-spin" style="display:grid"><x-heroicon-o-arrow-path /></span>
                    </button>
                </div>

                <button type="submit" class="wm-icon-btn is-send" title="ارسال (Enter)" wire:loading.attr="disabled" wire:target="sendMessage,generateReply">
                    <x-heroicon-m-paper-airplane style="transform:scaleX(-1)" />
                </button>
            </div>
            <div class="wm-hint">Enter برای ارسال · Ctrl+Enter برای خط جدید · میکروفون برای پیام صوتی</div>
        </form>
    </section>
</x-filament-panels::page>
