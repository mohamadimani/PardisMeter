{{--
    Jalali date input for plain Livewire pages (not Filament form fields): the
    same picker as filament/forms/jalali-date (public/js/jalali-picker.js),
    bound to the Livewire property $statePath, which holds Jalali text such as
    "۱۴۰۵/۰۸/۰۱". wire:key makes it re-read the property when the page sets it
    (the quick-range buttons on the reports page).
--}}
<div
    wire:key="jd-{{ $statePath }}-{{ $key ?? '' }}"
    x-data="jalaliPicker('{{ $statePath }}', false)"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="jd-field"
>
    <div class="jd-control">
        <input type="text" x-model="value" @focus="open = true" placeholder="۱۴۰۵/۰۸/۰۱" dir="ltr" class="fi-input jd-input" />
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
                <button type="button" x-show="d !== null" @click="pick(d)"
                    :class="{ 'is-selected': d && isSelected(d), 'is-today': d && isToday(d) }"
                    x-text="d ? label(d) : ''"></button>
            </template>
        </div>
        <div class="jd-foot">
            <button type="button" @click="today()">امروز</button>
            <button type="button" @click="clear()">پاک کردن</button>
        </div>
    </div>
</div>
