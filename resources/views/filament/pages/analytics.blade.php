@php
    use App\Support\Analytics\GeoIp;
    use App\Models\Visit;
    use App\Support\Analytics\Sources;

    /** Bar width as a share of the largest row, so each list reads as a chart. */
    $share = fn ($value, $max) => $max > 0 ? max(2, round($value / $max * 100)) : 0;
@endphp

<x-filament-panels::page>

    {{-- ── Range selector + live count ──────────────────────────────── --}}
    <div class="an-bar">
        <div class="an-ranges">
            @foreach ($ranges as $days => $label)
                <button type="button" wire:click="setRange({{ $days }})"
                        class="an-range {{ $range === $days ? 'is-active' : '' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="an-live" title="بازدیدکننده‌هایی که در ۵ دقیقه‌ی اخیر صفحه‌ای را باز کرده‌اند">
            <span class="an-live-dot {{ $live > 0 ? 'is-on' : '' }}"></span>
            <span><strong>{{ number_format($live) }}</strong> نفر همین حالا</span>
        </div>
    </div>

    {{-- ── Headline numbers ─────────────────────────────────────────── --}}
    @php
        $cards = [
            ['بازدید کل', $summary['views'], $change['views'], 'مجموع صفحات باز شده، شامل ربات‌ها'],
            ['آدم واقعی', $summary['people'], $change['people'], 'بازدیدکننده‌های یکتایی که مرورگرشان واقعا صفحه را اجرا کرد'],
            ['نشست', $summary['sessions'], $change['sessions'], 'هر بازدید با فاصله‌ی بیش از ۳۰ دقیقه، یک نشست تازه است'],
            ['ربات', $summary['bot_views'], null, 'درخواست‌هایی که خودشان را خزنده معرفی کردند'],
        ];
    @endphp

    <div class="an-cards">
        @foreach ($cards as [$label, $value, $delta, $hint])
            <div class="an-card" title="{{ $hint }}">
                <span class="an-card-label">{{ $label }}</span>
                <span class="an-card-value">{{ number_format($value) }}</span>

                @if ($delta !== null)
                    <span class="an-delta {{ $delta > 0 ? 'is-up' : ($delta < 0 ? 'is-down' : '') }}">
                        {{ $delta > 0 ? '▲' : ($delta < 0 ? '▼' : '—') }}
                        {{ number_format(abs($delta), 1) }}٪
                        <span class="an-delta-note">نسبت به دوره‌ی قبل</span>
                    </span>
                @elseif ($label === 'ربات')
                    <span class="an-delta">{{ number_format($summary['bot_share'], 1) }}٪ از کل ترافیک</span>
                @else
                    <span class="an-delta">دوره‌ی قبلی داده‌ای ندارد</span>
                @endif
            </div>
        @endforeach
    </div>

    {{--
        The honest caveat, stated where the numbers are read rather than buried
        in a docblock: "بازدید کل" counts anything that asked for a page, and
        "آدم واقعی" counts only what proved it was a browser. Neither is wrong;
        they answer different questions, and the gap between them is the point.
    --}}
    @if ($summary['views'] > 0 && $summary['human_views'] === 0)
        <div class="an-note an-note-warn">
            هیچ بازدیدی هنوز به‌عنوان «آدم واقعی» تأیید نشده است. اگر سایت تازه بالا آمده طبیعی است؛
            در غیر این صورت یعنی اسکریپت تأیید در صفحات اجرا نمی‌شود.
        </div>
    @endif

    {{-- ── Trend ────────────────────────────────────────────────────── --}}
    <div class="an-panel">
        <div class="an-panel-head">
            <h3>روند بازدید</h3>
            <div class="an-legend">
                <span><i class="an-dot an-dot-views"></i> بازدید</span>
                <span><i class="an-dot an-dot-people"></i> آدم واقعی</span>
                <span><i class="an-dot an-dot-bots"></i> ربات</span>
            </div>
        </div>

        @php
            $max = max(1, max($daily['views'] ?: [1]));
            $count = count($daily['labels']);
        @endphp

        @if ($count === 0 || $max <= 1 && array_sum($daily['views']) === 0)
            <p class="an-empty">هنوز داده‌ای برای این بازه ثبت نشده است.</p>
        @else
            <div class="an-chart" style="--cols: {{ $count }}">
                @foreach ($daily['labels'] as $i => $label)
                    @php
                        $v = $daily['views'][$i];
                        $p = $daily['people'][$i];
                        $b = $daily['bots'][$i];
                    @endphp
                    <div class="an-col" title="{{ $label }} — بازدید: {{ number_format($v) }}، آدم: {{ number_format($p) }}، ربات: {{ number_format($b) }}">
                        <div class="an-stack">
                            <div class="an-bar-people" style="height: {{ $share($p, $max) }}%"></div>
                            <div class="an-bar-bots" style="height: {{ $share($b, $max) }}%"></div>
                            <div class="an-bar-views" style="height: {{ $share($v, $max) }}%"></div>
                        </div>
                        <span class="an-col-label">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ── Secondary metrics ────────────────────────────────────────── --}}
    <div class="an-cards an-cards-sm">
        <div class="an-card" title="میانگین زمانی که بازدیدکننده روی صفحه ماند">
            <span class="an-card-label">میانگین ماندن</span>
            <span class="an-card-value">
                @if ($avgTime === null) — @else {{ $avgTime }}<small> ثانیه</small> @endif
            </span>
        </div>

        <div class="an-card" title="درصد نشست‌هایی که فقط یک صفحه دیدند و رفتند">
            <span class="an-card-label">نرخ پرش</span>
            <span class="an-card-value">
                @if ($bounce === null) — @else {{ number_format($bounce, 1) }}<small>٪</small> @endif
            </span>
        </div>

        <div class="an-card" title="بازدید صفحه به ازای هر نشست">
            <span class="an-card-label">صفحه در هر نشست</span>
            <span class="an-card-value">
                {{ $summary['sessions'] > 0 ? number_format($summary['views'] / $summary['sessions'], 1) : '—' }}
            </span>
        </div>

        <div class="an-card" title="کل ردیف‌های ثبت‌شده در دیتابیس">
            <span class="an-card-label">ردیف‌های ثبت‌شده</span>
            <span class="an-card-value">{{ number_format($totalRows) }}</span>
        </div>
    </div>

    {{-- ── Breakdowns ───────────────────────────────────────────────── --}}
    @php
        $lists = [
            ['از کجا آمدند', $sources, fn ($v) => Visit::SOURCE_LABELS[$v] ?? $v, null],
            ['منبع ورود (سایت‌ها و لینک‌های تبلیغ)', $sourceNames, fn ($v) => Sources::label($v), null],
            ['پیام و سفارش به تفکیک منبع', $leadSources, fn ($v) => $v === 'unknown' ? 'نامشخص (پیش از ثبت منبع)' : Sources::label($v), null],
            ['کشور', $countries, fn ($v) => GeoIp::flag($v) . ' ' . GeoIp::name($v), $hasGeo ? null : 'فایل تشخیص کشور نصب نشده است'],
            ['دستگاه', $devices, fn ($v) => Visit::DEVICE_LABELS[$v] ?? $v, null],
            ['مرورگر', $browsers, fn ($v) => $v, null],
            ['سیستم‌عامل', $platforms, fn ($v) => $v, null],
            ['زبان', $locales, fn ($v) => $v, null],
            ['سایت‌های ارجاع‌دهنده', $refererHosts, fn ($v) => $v, null],
            ['ربات‌ها', $bots, fn ($v) => $v, null],
        ];
    @endphp

    <div class="an-grid">
        @foreach ($lists as [$title, $rows, $format, $warning])
            <div class="an-panel">
                <div class="an-panel-head"><h3>{{ $title }}</h3></div>

                @if ($warning)
                    <p class="an-empty">{{ $warning }}</p>
                @elseif ($rows->isEmpty())
                    <p class="an-empty">داده‌ای نیست.</p>
                @else
                    @php $top = $rows->max('views'); @endphp
                    <ul class="an-list">
                        @foreach ($rows as $row)
                            <li>
                                <span class="an-list-fill" style="width: {{ $share($row->views, $top) }}%"></span>
                                <span class="an-list-name">{{ $format($row->value) }}</span>
                                <span class="an-list-value">{{ number_format($row->views) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>

    {{-- ── Top pages ────────────────────────────────────────────────── --}}
    <div class="an-panel">
        <div class="an-panel-head"><h3>پربازدیدترین صفحات</h3></div>

        @if ($pages->isEmpty())
            <p class="an-empty">داده‌ای نیست.</p>
        @else
            @php $topPage = $pages->max('views'); @endphp
            <ul class="an-list an-list-wide">
                @foreach ($pages as $row)
                    <li>
                        <span class="an-list-fill" style="width: {{ $share($row->views, $topPage) }}%"></span>
                        <span class="an-list-name" dir="ltr">{{ $row->value }}</span>
                        <span class="an-list-value">
                            {{ number_format($row->views) }}
                            <small>({{ number_format($row->visitors) }} نفر)</small>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- ── Live tail ────────────────────────────────────────────────── --}}
    <div class="an-panel">
        <div class="an-panel-head">
            <h3>آخرین بازدیدها</h3>
            <a href="{{ \App\Filament\Resources\VisitResource::getUrl() }}" class="an-more">همه‌ی ردیف‌ها ←</a>
        </div>

        @if ($recent->isEmpty())
            <p class="an-empty">هنوز بازدیدی ثبت نشده است.</p>
        @else
            <div class="an-table-wrap">
                <table class="an-table">
                    <thead>
                        <tr>
                            <th>زمان</th>
                            <th>صفحه</th>
                            <th>کشور</th>
                            <th>دستگاه</th>
                            <th>مرورگر</th>
                            <th>منبع</th>
                            <th>نوع</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $visit)
                            <tr class="{{ $visit->is_bot ? 'is-bot' : '' }}">
                                <td dir="ltr">{{ $visit->created_at?->diffForHumans(short: true) }}</td>
                                <td dir="ltr" class="an-td-path" title="{{ $visit->fullPath() }}">{{ $visit->path }}</td>
                                <td>{{ $visit->countryFlag() }} {{ $visit->countryName() }}</td>
                                <td>{{ $visit->deviceLabel() }}</td>
                                <td>{{ $visit->browserLabel() }}</td>
                                <td>{{ $visit->sourceLabel() }}{{ $visit->search_engine ? ' — ' . $visit->search_engine : '' }}</td>
                                <td>
                                    @if ($visit->is_bot)
                                        <span class="an-tag an-tag-bot">ربات</span>
                                    @elseif ($visit->is_human_verified)
                                        <span class="an-tag an-tag-human">تأییدشده</span>
                                    @else
                                        <span class="an-tag">نامعلوم</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- ── Setup hints, shown only while something is missing ───────── --}}
    @unless ($hasGeo)
        <div class="an-note">
            <strong>تشخیص کشور فعال نیست.</strong>
            فایل <code>storage/app/geoip/ipv4-country.bin</code> وجود ندارد، بنابراین ستون کشور خالی می‌ماند.
            روی سیستم خودتان یک CSV رایگان از db-ip یا ip2location بگیرید و این را بزنید:
            <code dir="ltr">php artisan analytics:build-geoip path/to/file.csv</code>
            سپس فایل ساخته‌شده را در همان مسیر روی هاست بگذارید.
        </div>
    @endunless
</x-filament-panels::page>
