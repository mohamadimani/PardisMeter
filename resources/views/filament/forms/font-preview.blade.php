{{--
    Live preview of the two chosen fonts.

    Both selects are entangled directly, so switching either one re-types the
    sample instantly — no Livewire round-trip and nothing saved until
    "ذخیره تغییرات" is pressed.

    Every family's @font-face block is linked once at the top, otherwise a face
    that is not currently active would have nothing to render with and the
    preview would silently fall back to the panel's own font.

    The families are bound to this block only, never to :root, so they cannot
    leak out and re-type the admin panel.
--}}
@php
    $fonts = \App\Support\Fonts::all();

    $stacks = collect($fonts)
        ->map(fn (array $font, string $key): string => \App\Support\Fonts::familyStack($key))
        ->all();
@endphp

@once
    @foreach (collect($fonts)->pluck('css')->unique() as $stylesheet)
        <link rel="stylesheet" href="{{ asset($stylesheet) }}">
    @endforeach
@endonce

<div
    x-data="{
        body: $wire.$entangle('data.{{ \App\Support\Fonts::BODY_KEY }}'),
        display: $wire.$entangle('data.{{ \App\Support\Fonts::DISPLAY_KEY }}'),
        stacks: @js($stacks),
        get style() {
            return `--fp-body: ${this.stacks[this.body] ?? 'inherit'}; --fp-display: ${this.stacks[this.display] ?? 'inherit'}`;
        },
    }"
    class="fp-preview"
    x-bind:style="style"
>
    <span class="fp-label">پیش‌نمایش زنده</span>

    <p class="fp-eyebrow">نمونه‌کارها</p>

    <h3 class="fp-title">طراحی و توسعه‌ی وب‌سایت اختصاصی</h3>

    <p class="fp-text">
        متن نمونه برای سنجیدن خوانایی در اندازه‌ی واقعیِ بدنه. قلم تیتر و قلم متن
        عمداً از هم جدا انتخاب می‌شوند تا تضادشان سلسله‌مراتب صفحه را بسازد.
    </p>

    <p class="fp-digits">۰۱۲۳۴۵۶۷۸۹ · 0123456789 · ۱۴۰۴/۰۶/۱۹</p>

    <div class="fp-names">
        <span>تیتر: <b x-text="Object.entries(@js(collect($fonts)->map(fn ($f) => $f['name'])->all())).find(([k]) => k === display)?.[1] ?? '—'"></b></span>
        <span>متن: <b x-text="Object.entries(@js(collect($fonts)->map(fn ($f) => $f['name'])->all())).find(([k]) => k === body)?.[1] ?? '—'"></b></span>
    </div>
</div>
