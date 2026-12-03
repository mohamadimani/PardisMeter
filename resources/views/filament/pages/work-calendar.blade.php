{{-- Styles: public/css/work-manager.css (wm-* classes). --}}
@php
    $icon = ['task' => 'heroicon-o-clipboard-document-check', 'reminder' => 'heroicon-o-bell', 'project' => 'heroicon-o-flag'];
    $fa = fn ($s) => \App\Support\JalaliDate::persianDigits((string) $s);
@endphp

<x-filament-panels::page>
    <div class="wm-page" x-data="{ day: null }">

        <section class="wm-card">
            <div class="wm-cal-head">
                <div class="wm-actions">
                    <button type="button" class="wm-btn" wire:click="previousMonth"><x-heroicon-o-chevron-right /> ماه قبل</button>
                    <button type="button" class="wm-btn" wire:click="thisMonth">امروز</button>
                    <button type="button" class="wm-btn" wire:click="nextMonth">ماه بعد <x-heroicon-o-chevron-left /></button>
                </div>
                <div class="wm-cal-title">{{ $monthTitle }}</div>
                <div class="wm-legend">
                    <span><span class="wm-dot wm-ev-task"></span>وظیفه ({{ $fa($counts['task']) }})</span>
                    <span><span class="wm-dot wm-ev-reminder"></span>یادآوری ({{ $fa($counts['reminder']) }})</span>
                    <span><span class="wm-dot wm-ev-project"></span>تحویل پروژه ({{ $fa($counts['project']) }})</span>
                </div>
            </div>

            <div class="wm-cal-wrap">
                <div class="wm-cal">
                    @foreach (['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'] as $weekday)
                        <div class="wm-cal-dow">{{ $weekday }}</div>
                    @endforeach

                    @foreach ($days as $i => $d)
                        <div @class(['wm-cal-day', 'is-out' => ! $d['inMonth'], 'is-today' => $d['isToday'], 'is-friday' => $d['isFriday']])
                             style="{{ $i % 7 === 0 ? 'border-inline-start:0' : '' }}">
                            <span class="wm-cal-num" title="{{ $d['jalaliDate'] }}">{{ $d['jalaliDay'] }}</span>

                            @foreach (array_slice($d['events'], 0, 3) as $e)
                                <a href="{{ $e['url'] }}" @class(['wm-ev', 'wm-ev-' . $e['type'], 'is-done' => $e['done']]) title="{{ $e['label'] }}: {{ $e['title'] }}{{ $e['time'] ? ' — ' . $e['time'] : '' }}">
                                    @if ($e['time']) <span class="wm-ev-time">{{ $fa($e['time']) }}</span> @endif
                                    <span class="wm-ev-text">{{ $e['title'] }}</span>
                                </a>
                            @endforeach

                            @if (count($d['events']) > 3)
                                <button type="button" class="wm-more" @click="day = @js($d['key'])">+{{ $fa(count($d['events']) - 3) }} مورد دیگر</button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <p class="wm-hint" style="margin:0">روی هر مورد بزنی صفحه‌ی ویرایشش باز می‌شود. موارد انجام‌شده خط‌خورده نمایش داده می‌شوند.</p>

        {{-- Full list for a busy day --}}
        @foreach ($days as $d)
            @if (count($d['events']) > 3)
                <div class="wm-modal-bg" x-show="day === @js($d['key'])" x-cloak x-transition.opacity @click.self="day = null" @keydown.escape.window="day = null">
                    <div class="wm-modal">
                        <div class="wm-card-head">
                            <h3 class="wm-card-title"><x-heroicon-o-calendar-days /> {{ $d['jalaliDate'] }} <span class="wm-count">{{ $fa(count($d['events'])) }}</span></h3>
                            <button type="button" class="wm-icon-btn" @click="day = null" aria-label="بستن"><x-heroicon-o-x-mark /></button>
                        </div>
                        <div class="wm-modal-list">
                            @foreach ($d['events'] as $e)
                                <a href="{{ $e['url'] }}" @class(['wm-ev', 'wm-ev-' . $e['type'], 'is-done' => $e['done']])>
                                    <span class="wm-ev-time">{{ $e['time'] ? $fa($e['time']) : $e['label'] }}</span>
                                    <span class="wm-ev-text">{{ $e['title'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</x-filament-panels::page>
