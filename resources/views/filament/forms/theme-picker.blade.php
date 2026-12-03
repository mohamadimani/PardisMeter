{{--
    Theme picker with a live preview.

    The preview is a miniature of the real site — header, hero, card, button,
    sidebar row — not a strip of coloured squares, because that is where the
    theme is actually seen. The shades used here are the ones the public
    templates reach for most: brand-600 for the header and buttons, a 600→400
    gradient for the hero, brand-50 behind cards, brand-700 for headings.

    Switching happens entirely in Alpine: every theme's CSS variables are
    printed once into `vars`, so clicking a swatch repaints the preview with no
    Livewire round-trip. Nothing is saved until "ذخیره تغییرات" is pressed.

    The variables are bound to the preview element itself, never to :root, so
    they cannot leak out and repaint the admin panel.
--}}
@php
    $themes = config('themes.themes', []);

    $themeVars = collect($themes)
        ->map(fn (array $theme): string => collect($theme['shades'] ?? [])
            ->map(fn (string $rgb, string|int $shade): string => "--brand-{$shade}: {$rgb}")
            ->implode('; '))
        ->all();
@endphp

<div
    x-data="{
        state: $wire.$entangle('{{ $getStatePath() }}'),
        vars: @js($themeVars),
        get previewStyle() {
            return this.vars[this.state] ?? Object.values(this.vars)[0] ?? '';
        },
    }"
    class="tp-picker"
>
    <div class="tp-grid">
        @foreach ($themes as $key => $theme)
            @php $shades = $theme['shades']; @endphp

            <button
                type="button"
                @click="state = @js($key)"
                title="{{ $theme['name'] }}"
                class="tp-option"
                x-bind:style="state === @js($key) ? 'border-color: rgb({{ $shades['600'] }})' : ''"
            >
                <span
                    class="tp-option-swatch"
                    style="background-image: linear-gradient(135deg, rgb({{ $shades['400'] }}), rgb({{ $shades['700'] }}))"
                >
                    <span class="tp-option-aa" style="color: rgb({{ $shades['700'] }})">Aa</span>

                    <span
                        x-show="state === @js($key)"
                        x-cloak
                        class="tp-option-check"
                        style="color: rgb({{ $shades['700'] }})"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                </span>

                <span class="tp-option-name">{{ $theme['name'] }}</span>
            </button>
        @endforeach
    </div>

    <div class="theme-preview" x-bind:style="previewStyle">
        <span class="tp-label">پیش‌نمایش زنده</span>

        <div class="tp-frame">
            <div class="tp-header">
                <span class="tp-logo">بامبو وب</span>
                <span class="tp-nav">خدمات · نمونه‌کارها · مقالات · تماس</span>
            </div>

            <div class="tp-hero">
                <span class="tp-hero-title">طراحی و توسعه‌ی وب‌سایت</span>
                <span class="tp-hero-btn">درخواست مشاوره</span>
            </div>

            <div class="tp-body">
                <div class="tp-card">
                    <span class="tp-card-title">سامانه‌ی CRM</span>
                    <p>متن نمونه، برای دیدن رنگ نوشته و زمینه‌ی کارت.</p>
                    <span class="tp-btn">بیشتر بخوانید</span>
                </div>

                <div class="tp-aside">
                    <span class="tp-row is-active">دسته‌بندی‌ها</span>
                    <span class="tp-row">برچسب‌ها</span>
                    <span class="tp-row">بایگانی</span>
                </div>
            </div>
        </div>

        {{-- The strip inherits --brand-* from .theme-preview, so plain CSS is enough. --}}
        <div class="tp-swatches">
            @foreach (['50', '100', '400', '600', '700', '900'] as $shade)
                <span style="background: rgb(var(--brand-{{ $shade }}))" title="brand-{{ $shade }}"></span>
            @endforeach
        </div>
    </div>
</div>
