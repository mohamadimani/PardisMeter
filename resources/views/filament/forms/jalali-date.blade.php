{{--
    Jalali date field: a text input you can type into, plus a calendar popup.

    The conversion and the calendar logic live in public/js/jalali-picker.js,
    registered as an Alpine component — the maths is long enough that inlining
    it here would bury the markup.
--}}
@php $withTime = (bool) ($withTime ?? false); @endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="jalaliPicker('{{ $getStatePath() }}', {{ $withTime ? 'true' : 'false' }})"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        class="jd-field"
    >
        <div class="jd-control">
            <input
                type="text"
                x-model="value"
                @focus="open = true"
                placeholder="۱۴۰۴/۰۶/۲۰"
                dir="ltr"
                class="fi-input jd-input"
            />
            @if ($withTime)
                {{-- Native time input: a 24-hour clock picker on every browser,
                     no extra script. Always Tehran time — the server converts. --}}
                <input
                    type="time"
                    x-model="time"
                    dir="ltr"
                    aria-label="ساعت"
                    class="fi-input jd-input jd-time"
                />
            @endif
            <button type="button" @click="open = !open" class="jd-toggle" aria-label="تقویم">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="3" y="5" width="18" height="16" rx="1" />
                    <path stroke-linecap="round" d="M3 10h18M8 3v4M16 3v4" />
                </svg>
            </button>
        </div>

        <div x-show="open" x-cloak x-transition.opacity class="jd-panel">
            <div class="jd-head">
                <button type="button" @click="prev()" aria-label="ماه قبل">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
                <span x-text="monthLabel"></span>
                <button type="button" @click="next()" aria-label="ماه بعد">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
            </div>

            <div class="jd-grid jd-weekdays">
                <template x-for="w in weekdays" :key="w"><span x-text="w"></span></template>
            </div>

            <div class="jd-grid">
                <template x-for="(d, i) in days" :key="i">
                    <button
                        type="button"
                        x-show="d !== null"
                        @click="pick(d)"
                        :class="{ 'is-selected': d && isSelected(d), 'is-today': d && isToday(d) }"
                        x-text="d ? label(d) : ''"
                    ></button>
                </template>
            </div>

            <div class="jd-foot">
                <button type="button" @click="today()">امروز</button>
                <button type="button" @click="clear()">پاک کردن</button>
            </div>
        </div>
    </div>
</x-dynamic-component>
