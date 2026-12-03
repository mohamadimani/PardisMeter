{{--
    «گزارش صبحگاهی» — App\Filament\Pages\MorningReport.
    Renders the stored snapshot ($r) built by App\Support\ExecutiveReport;
    every number on this page comes from it. Styles: public/css/work-manager.css.
--}}
@php
    $toman = fn ($v) => number_format((int) $v);
    $typeIcon = ['task' => 'heroicon-o-clipboard-document-check', 'project' => 'heroicon-o-briefcase', 'reminder' => 'heroicon-o-bell', 'transaction' => 'heroicon-o-banknotes'];
    $prioTone = ['urgent' => 'wm-tone-danger', 'high' => 'wm-tone-warning', 'normal' => 'wm-tone-info', 'low' => 'wm-tone-gray'];
@endphp

<x-filament-panels::page>
@if ($missing)
    <section class="wm-card"><div class="wm-empty"><x-heroicon-o-wrench-screwdriver />
        جدول گزارش‌ها هنوز ساخته نشده است. از صفحه‌ی «به‌روزرسانی دیتابیس» مایگریشن‌ها را اجرا کن.</div></section>
@else
<div class="wm-page">

    {{-- 1. Welcome --}}
    <div class="wm-hero">
        <div>
            <h2>{{ $isToday ? 'صبح بخیر! برنامه‌ی امروزت آماده است.' : 'گزارش ' . $r['meta']['date_jalali'] }}</h2>
            <p>{{ $r['meta']['date_jalali'] }} · تهیه‌شده {{ $generatedAt }} · هفته‌ی جاری: {{ $r['meta']['week_jalali'] }}</p>
        </div>
        <div class="wm-actions">
            @if ($isToday)
                <button type="button" class="wm-btn" wire:click="refreshReport" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="refreshReport" style="display:inline-flex"><x-heroicon-o-arrow-path /></span>
                    <span wire:loading wire:target="refreshReport" class="wm-spin" style="display:inline-flex"><x-heroicon-o-arrow-path /></span>
                    به‌روزرسانی گزارش
                </button>
            @else
                <button type="button" class="wm-btn" wire:click="showReport(null)"><x-heroicon-o-sun /> گزارش امروز</button>
            @endif
            <a href="{{ $chatUrl }}" class="wm-btn"><x-heroicon-o-sparkles /> گفتگو درباره‌ی گزارش</a>
            @if ($history->count() > 1)
                <select class="wm-btn" style="padding-inline-end:2rem" onchange="@this.call('showReport', this.value ? parseInt(this.value) : null)">
                    <option value="">گزارش روزهای قبل…</option>
                    @foreach ($history as $h)
                        <option value="{{ $h->id }}" @selected($h->id === $report->id)>{{ \App\Support\LocalizedDate::format($h->report_date, 'fa', 'EEEE d MMMM') }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>

    {{-- 2. Cards --}}
    <div class="wm-stats">
        <div class="wm-stat"><span class="wm-stat-icon"><x-heroicon-o-clipboard-document-check /></span><span><div class="wm-stat-label">وظایف امروز</div><div class="wm-stat-value">{{ $r['cards']['tasks_today'] }}</div></span></div>
        <div class="wm-stat {{ $r['cards']['projects_attention'] ? 'wm-tone-danger' : 'wm-tone-gray' }}"><span class="wm-stat-icon"><x-heroicon-o-briefcase /></span><span><div class="wm-stat-label">پروژه‌های نیازمند توجه</div><div class="wm-stat-value">{{ $r['cards']['projects_attention'] }}</div></span></div>
        <div class="wm-stat wm-tone-info"><span class="wm-stat-icon"><x-heroicon-o-user-group /></span><span><div class="wm-stat-label">پیگیری مشتریان</div><div class="wm-stat-value">{{ $r['cards']['customers_followup'] }}</div></span></div>
        <div class="wm-stat {{ $r['cards']['payments_overdue'] ? 'wm-tone-warning' : 'wm-tone-gray' }}"><span class="wm-stat-icon"><x-heroicon-o-banknotes /></span><span><div class="wm-stat-label">پرداخت‌های سررسیدشده</div><div class="wm-stat-value">{{ $r['cards']['payments_overdue'] }}</div></span></div>
    </div>

    {{-- 8. AI advice: AIExecutiveAnalysisService; runs after render (wire:init) so the numbers never wait for it. --}}
    <section class="wm-card wm-tone-info" @if ($report->ai_status === 'pending') wire:init="runAnalysis" @endif>
        <div class="wm-card-head">
            <h3 class="wm-card-title"><x-heroicon-o-light-bulb /> پیشنهاد مدیر هوشمند</h3>
            @if ($report->ai_status === 'ok' && isset($r['ai']['at']))
                <span class="wm-row-meta">{{ \App\Support\LocalizedDate::toJalaliDateTime(\Illuminate\Support\Carbon::parse($r['ai']['at'])) }}</span>
            @endif
        </div>
        <div class="wm-card-body wm-pad">
            @if ($report->ai_status === 'ok' && $report->ai_analysis)
                <div class="wm-ai-note">{{ $report->ai_analysis }}</div>
                <div class="wm-hint">این تحلیل فقط از روی اعداد همین گزارش نوشته شده؛ برای پرسیدن «چرا» از دکمه‌ی «گفتگو درباره‌ی گزارش» استفاده کن.</div>
            @elseif ($report->ai_status === 'pending')
                <div class="wm-row-meta" style="font-size:.85rem;align-items:center">
                    <span class="wm-spin" style="display:inline-flex"><x-heroicon-o-arrow-path style="width:1rem;height:1rem" /></span>
                    مدیر هوشمند در حال بررسی گزارش امروز است…
                </div>
            @elseif ($report->ai_status === 'failed')
                <div class="wm-row-meta" style="font-size:.85rem;flex-direction:column;align-items:flex-start;gap:.6rem">
                    <span>تحلیل هوشمند آماده نشد: {{ $r['ai_error'] ?? 'خطای نامشخص' }} آمار گزارش بالا و پایین معتبر است.</span>
                    <button type="button" class="wm-btn" wire:click="runAnalysis" wire:loading.attr="disabled"><x-heroicon-o-arrow-path /> تلاش دوباره</button>
                </div>
            @else
                <div class="wm-row-meta" style="font-size:.85rem">اتصال هوش مصنوعی روی سرور تنظیم نشده؛ فهرست «اولویت‌های امروز» با قواعد مشخص از روی همین داده‌ها مرتب شده است.</div>
            @endif
        </div>
    </section>

    <div class="wm-grid-2">
        {{-- 3. Priorities --}}
        <section class="wm-card wm-tone-danger">
            <div class="wm-card-head"><h3 class="wm-card-title"><x-heroicon-o-fire /> اولویت‌های امروز <span class="wm-count">{{ $r['priorities']['total'] }}</span></h3></div>
            <div class="wm-card-body">
                @forelse ($r['priorities']['items'] as $i => $item)
                    <a href="{{ $url($item['type'], $item['id']) }}" class="wm-row">
                        <span class="wm-badge {{ $i < 3 ? 'wm-tone-danger' : 'wm-tone-gray' }}" style="min-width:1.9rem;justify-content:center">{{ $i + 1 }}</span>
                        <div class="wm-row-main">
                            <div class="wm-row-title">{{ $item['title'] }}</div>
                            <div class="wm-row-meta"><span><x-dynamic-component :component="$typeIcon[$item['type']] ?? 'heroicon-o-minus'" /> {{ $item['reason'] }}</span></div>
                        </div>
                    </a>
                @empty
                    <div class="wm-empty"><x-heroicon-o-check-circle /> امروز کار فوری یا عقب‌افتاده‌ای نداری.</div>
                @endforelse
                @foreach ($r['priorities']['conflicts'] as $c)
                    <div class="wm-row" style="color:rgb(var(--warning-700))"><x-heroicon-o-exclamation-triangle style="width:1rem;height:1rem;flex:none" /> <span style="font-size:.8rem">تداخل زمانی ساعت {{ $c['time'] }}: «{{ $c['a'] }}» و «{{ $c['b'] }}»</span></div>
                @endforeach
            </div>
        </section>

        {{-- 1b. Today's overview --}}
        <section class="wm-card">
            <div class="wm-card-head"><h3 class="wm-card-title"><x-heroicon-o-sun /> وضعیت کلی امروز</h3></div>
            <div class="wm-card-body">
                @php $c = $r['tasks']['counts']; $rc = $r['reminders']['counts']; @endphp
                @foreach ([
                    ['وظایف امروز', $c['today_total'], 'wm-tone-info'],
                    ['تکمیل‌شده امروز', $c['today_done'], 'wm-tone-success'],
                    ['در حال انجام', $c['today_doing'], 'wm-tone-info'],
                    ['انجام‌نشده', $c['today_todo'], 'wm-tone-gray'],
                    ['عقب‌افتاده', $c['overdue'], $c['overdue'] ? 'wm-tone-danger' : 'wm-tone-gray'],
                    ['یادآوری‌های امروز', $rc['today'], 'wm-tone-warning'],
                    ['کارهای باز با اولویت بالا', $c['high_priority_open'], $c['high_priority_open'] ? 'wm-tone-warning' : 'wm-tone-gray'],
                ] as [$label, $value, $tone])
                    <div class="wm-row"><div class="wm-row-main"><div class="wm-row-title" style="font-weight:500">{{ $label }}</div></div><span class="wm-badge {{ $tone }}">{{ $value }}</span></div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- 4. Projects --}}
    <section class="wm-card wm-tone-info">
        <div class="wm-card-head">
            <h3 class="wm-card-title"><x-heroicon-o-briefcase /> پروژه‌ها <span class="wm-count">{{ $r['projects']['counts']['active'] }} فعال · {{ $r['projects']['counts']['delayed'] }} تأخیر · {{ $r['projects']['counts']['due_soon'] }} نزدیک موعد</span></h3>
        </div>
        <div class="wm-table-wrap">
            <table class="wm-table">
                <thead><tr><th>پروژه</th><th>مشتری</th><th>وضعیت</th><th>شروع</th><th>تحویل</th><th>پیشرفت</th><th>وظایف (انجام/باز)</th><th>هشدار</th></tr></thead>
                <tbody>
                    @forelse (collect($r['projects']['projects'])->sortByDesc('needs_attention') as $p)
                        <tr style="cursor:pointer" onclick="window.location='{{ $url('project', $p['id']) }}'">
                            <td style="font-weight:700">{{ $p['title'] }}</td>
                            <td>{{ $p['client'] ?? '—' }}</td>
                            <td><span class="wm-badge wm-tone-info">{{ $p['status_label'] }}</span></td>
                            <td>{{ $p['start'] ?? '—' }}</td>
                            <td class="{{ $p['delayed'] ? 'wm-money-neg' : '' }}">{{ $p['due'] ?? 'ثبت نشده' }}</td>
                            <td>{{ $p['progress'] === null ? 'نامشخص' : $p['progress'] . '٪' }}</td>
                            <td>{{ $p['tasks_done'] }} / {{ $p['tasks_open'] }}</td>
                            <td>
                                @if ($p['needs_attention'])
                                    <span class="wm-badge {{ $p['delayed'] ? 'wm-tone-danger' : 'wm-tone-warning' }}">{{ implode('، ', $p['reasons']) }}</span>
                                @else
                                    <span class="wm-badge wm-tone-success">مشکلی نیست</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><div class="wm-empty"><x-heroicon-o-briefcase /> پروژه‌ی فعالی نداری.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- 5. Money --}}
    @php $f = $r['finance']; @endphp
    <section class="wm-card">
        <div class="wm-card-head"><h3 class="wm-card-title"><x-heroicon-o-banknotes /> وضعیت مالی</h3></div>
        <div class="wm-card-body wm-pad">
            <div class="wm-stats">
                <div class="wm-stat wm-tone-success"><span class="wm-stat-icon"><x-heroicon-o-arrow-down-left /></span><span><div class="wm-stat-label">دریافتی امروز / این هفته</div><div class="wm-stat-value" style="font-size:1.1rem">{{ $toman($f['today']['income']) }} / {{ $toman($f['week']['income']) }}<small>تومان</small></div></span></div>
                <div class="wm-stat wm-tone-danger"><span class="wm-stat-icon"><x-heroicon-o-arrow-up-right /></span><span><div class="wm-stat-label">پرداختی امروز / این هفته</div><div class="wm-stat-value" style="font-size:1.1rem">{{ $toman($f['today']['expense']) }} / {{ $toman($f['week']['expense']) }}<small>تومان</small></div></span></div>
                <div class="wm-stat wm-tone-warning"><span class="wm-stat-icon"><x-heroicon-o-hand-raised /></span><span><div class="wm-stat-label">طلب از مشتری‌ها (معوق)</div><div class="wm-stat-value" style="font-size:1.1rem">{{ $toman($f['owed_by_clients']['total'] ?? $f['receivable']['total']) }}<small>({{ $toman($f['receivable']['overdue_total']) }})</small></div></span></div>
                <div class="wm-stat wm-tone-info"><span class="wm-stat-icon"><x-heroicon-o-document-text /></span><span><div class="wm-stat-label">مانده‌ی قراردادها</div><div class="wm-stat-value" style="font-size:1.1rem">{{ $toman($f['contracts_with_balance']['total']) }}<small>تومان</small></div></span></div>
            </div>
        </div>
        <div class="wm-grid-2" style="padding:0 1.25rem 1.25rem">
            <div>
                <div class="wm-card-title" style="margin-bottom:.25rem;font-size:.85rem">دریافت‌ها و پرداخت‌های سررسیدشده و پیش رو</div>
                @php $money = array_merge(
                    array_map(fn ($t) => $t + ['k' => 'دریافت معوق', 'tone' => 'wm-tone-danger'], $f['receivable']['overdue']),
                    array_map(fn ($t) => $t + ['k' => 'پرداخت معوق', 'tone' => 'wm-tone-danger'], $f['payable']['overdue']),
                    array_map(fn ($t) => $t + ['k' => 'دریافت پیش رو', 'tone' => 'wm-tone-success'], $f['receivable']['upcoming']),
                    array_map(fn ($t) => $t + ['k' => 'پرداخت پیش رو', 'tone' => 'wm-tone-warning'], $f['payable']['upcoming']),
                ); @endphp
                @forelse ($money as $t)
                    <a href="{{ $url('transaction', $t['id']) }}" class="wm-row">
                        <div class="wm-row-main">
                            <div class="wm-row-title">{{ $t['title'] }}</div>
                            <div class="wm-row-meta"><span>{{ $t['date'] }}</span>@if ($t['client'])<span>{{ $t['client'] }}</span>@endif @if ($t['project'])<span>{{ $t['project'] }}</span>@endif</div>
                        </div>
                        <span class="wm-badge {{ $t['tone'] }}">{{ $t['k'] }} · {{ $toman($t['amount']) }}</span>
                    </a>
                @empty
                    <div class="wm-empty"><x-heroicon-o-check-circle /> دریافت یا پرداخت سررسیدشده‌ای در {{ $r['meta']['upcoming_days'] }} روز آینده نیست.</div>
                @endforelse
            </div>
            <div>
                <div class="wm-card-title" style="margin-bottom:.25rem;font-size:.85rem">قراردادهای دارای مانده</div>
                @forelse ($f['contracts_with_balance']['items'] as $c)
                    <a href="{{ $url('project', $c['id']) }}" class="wm-row">
                        <div class="wm-row-main"><div class="wm-row-title">{{ $c['title'] }}</div><div class="wm-row-meta"><span>{{ $c['client'] ?? 'بدون مشتری' }}</span><span>دریافت‌شده {{ $toman($c['received']) }} از {{ $toman($c['budget']) }}</span></div></div>
                        <span class="wm-badge wm-tone-warning">{{ $toman($c['remaining']) }}</span>
                    </a>
                @empty
                    <div class="wm-empty"><x-heroicon-o-check-circle /> قراردادی با مانده‌ی پرداخت نیست.</div>
                @endforelse
            </div>
        </div>
    </section>

    <div class="wm-grid-2">
        {{-- 6. Customers --}}
        <section class="wm-card wm-tone-info">
            <div class="wm-card-head"><h3 class="wm-card-title"><x-heroicon-o-user-group /> مشتریان نیازمند پیگیری <span class="wm-count">{{ $r['customers']['counts']['total'] }}</span></h3></div>
            <div class="wm-card-body">
                @forelse ($r['customers']['clients'] as $c)
                    <a href="{{ $url('client', $c['id']) }}" class="wm-row" style="align-items:flex-start">
                        <div class="wm-row-main">
                            <div class="wm-row-title">{{ $c['name'] }} @if ($c['projects'])<span style="font-weight:400;color:rgb(var(--gray-500))">· {{ implode('، ', $c['projects']) }}</span>@endif</div>
                            <div class="wm-row-meta" style="flex-direction:column;gap:.15rem">
                                @foreach ($c['reasons'] as $reason)<span>• {{ $reason }}</span>@endforeach
                                <span style="color:rgb(var(--primary-600));font-weight:600">اقدام بعدی: {{ $c['next_action'] }}</span>
                                <span>آخرین پیگیری: {{ ($c['last_contact'] ?? null) ? $c['last_contact'] . ' (' . $c['days_since_contact'] . ' روز پیش)' : 'ثبت نشده' }}</span>
                            </div>
                        </div>
                        @if ($c['today'])<span class="wm-badge wm-tone-danger">امروز</span>@endif
                    </a>
                @empty
                    <div class="wm-empty"><x-heroicon-o-face-smile /> مشتری‌ای که امروز دلیل مشخصی برای پیگیری داشته باشد پیدا نشد.</div>
                @endforelse
            </div>
        </section>

        {{-- 7. Reminders --}}
        <section class="wm-card wm-tone-warning">
            <div class="wm-card-head"><h3 class="wm-card-title"><x-heroicon-o-bell-alert /> یادآوری‌ها <span class="wm-count">{{ $r['reminders']['counts']['today_open'] }} باز امروز · {{ $r['reminders']['counts']['missed'] }} جامانده</span></h3></div>
            <div class="wm-card-body">
                @php $rem = array_merge(
                    array_map(fn ($x) => $x + ['k' => 'جامانده', 'tone' => 'wm-tone-danger'], $r['reminders']['missed']),
                    array_map(fn ($x) => $x + ['k' => $x['done'] ? 'انجام‌شده' : 'امروز', 'tone' => $x['done'] ? 'wm-tone-success' : 'wm-tone-warning'], $r['reminders']['today']),
                    array_map(fn ($x) => $x + ['k' => 'پیش رو', 'tone' => 'wm-tone-gray'], $r['reminders']['upcoming']),
                ); @endphp
                @forelse ($rem as $x)
                    <a href="{{ $url('reminder', $x['id']) }}" class="wm-row">
                        <div class="wm-row-main">
                            <div class="wm-row-title" style="{{ $x['done'] ? 'text-decoration:line-through;opacity:.6' : '' }}">{{ $x['title'] }}</div>
                            <div class="wm-row-meta"><span><x-heroicon-o-clock /> {{ $x['at'] }}</span>@if ($x['client'])<span>{{ $x['client'] }}</span>@endif</div>
                        </div>
                        <span class="wm-badge {{ $x['tone'] }}">{{ $x['k'] }}</span>
                    </a>
                @empty
                    <div class="wm-empty"><x-heroicon-o-bell-slash /> یادآوری‌ای برای امروز و هفته‌ی پیش رو نداری.</div>
                @endforelse
            </div>
        </section>
    </div>

    @if ($r['data_gaps'])
        <section class="wm-card wm-tone-gray">
            <div class="wm-card-head"><h3 class="wm-card-title"><x-heroicon-o-information-circle /> اطلاعات ناقص (به جای حدس، اعلام می‌شود)</h3></div>
            <div class="wm-card-body">
                @foreach ($r['data_gaps'] as $gap)<div class="wm-row"><span style="font-size:.8rem;color:rgb(var(--gray-600))">{{ $gap }}</span></div>@endforeach
            </div>
        </section>
    @endif
</div>
@endif
</x-filament-panels::page>
