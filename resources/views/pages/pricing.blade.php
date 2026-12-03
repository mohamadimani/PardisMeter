@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $dir = \App\Support\Locales::direction($locale);

    // Persian, Arabic and Urdu all read better with their own digits and
    // thousands separator; Intl handles that, we just hand it the tag.
    $numLocale = match ($locale) {
        'fa' => 'fa-IR',
        'ar' => 'ar-EG',
        'ur' => 'ur-PK',
        'ps' => 'ps-AF',
        default => 'en-US',
    };

    $iconPaths = collect(config('pricing-icons'))->map(fn ($i) => $i['path'])->all();
@endphp

@section('content')
    {{--
        The whole calculator is Alpine, not Livewire. Every tick is a checkbox
        toggle and a sum — a server round-trip per click would be slower and
        would drag 387 KB of livewire.js onto the page we are trying to keep
        fast. The catalogue is serialised once by PricingController.
    --}}
    <div x-data="pricingCalculator(@js($payload), @js($numLocale), @js($iconPaths))">

        {{-- ── Header ─────────────────────────────────────────────────── --}}
        <section class="border-b border-slate-200 bg-white">
            <div class="container-site py-12">
                <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                    <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                    <span class="mx-1">/</span><span class="text-slate-600">{{ __('site.pricing.title') }}</span>
                </nav>
                <h1 class="text-3xl font-black text-slate-900">{{ __('site.pricing.title') }}</h1>
                <p class="mt-2 max-w-2xl text-slate-500">{{ __('site.pricing.subtitle') }}</p>
            </div>
        </section>

        @if ($tabs->isEmpty())
            <section class="bg-slate-50 py-16">
                <div class="container-site">
                    <div class="border border-slate-200 bg-white p-12 text-center text-slate-400">
                        {{ __('site.pricing.empty') }}
                    </div>
                </div>
            </section>
        @else

        {{-- ── Tab strip ──────────────────────────────────────────────── --}}
        {{--
            On a phone the tabs are a two-column grid, not a horizontal scroller.

            The scroller hid tabs off the edge, and every cure for that was worse
            than the disease: a gradient laid a white smear over whichever tab sat
            under it, and a counter is a caption apologising for the layout. A grid
            has nothing to signal because nothing is hidden — the visitor sees all
            five choices at once and picks.

            An odd last tab spans both columns so the row never ends ragged.
            From sm up it goes back to a single inline row.
        --}}
        <section class="border-b border-slate-200 bg-white">
            <div class="container-site py-4">
                <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap"
                     role="tablist" aria-label="{{ __('site.pricing.choose_type') }}">
                    <template x-for="(t, i) in tabs" :key="t.id">
                        <button type="button" role="tab"
                                :aria-selected="active === i"
                                @click="selectTab(i)"
                                class="group relative flex min-h-[3.25rem] items-center justify-center gap-2 border px-3 py-2.5 text-center text-[13px] font-bold leading-snug transition sm:min-h-0 sm:justify-start sm:px-4 sm:py-3 sm:text-sm"
                                :class="[
                                    active === i
                                        ? 'border-brand-600 bg-brand-600 text-white'
                                        : 'border-slate-200 bg-white text-slate-600 hover:border-brand-400 hover:text-brand-700',
                                    (tabs.length % 2 === 1 && i === tabs.length - 1) ? 'col-span-2 sm:col-span-1' : '',
                                ]">
                            <svg x-show="iconPath(t.icon)" class="hidden h-5 w-5 shrink-0 sm:block" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" :d="iconPath(t.icon)"/>
                            </svg>
                            <span x-text="t.title"></span>
                            <span x-show="t.popular"
                                  class="px-1.5 py-0.5 text-[10px] font-bold"
                                  :class="active === i ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-700'"
                                  x-text="@js(__('site.pricing.popular'))"></span>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        {{-- ── Body ───────────────────────────────────────────────────── --}}
        <section class="bg-slate-50 py-10 lg:py-14">
            <div class="container-site grid items-start gap-8 lg:grid-cols-3">

                {{-- Modules --}}
                <div class="space-y-6 lg:col-span-2">

                    {{-- Base package --}}
                    <div class="border border-brand-200 bg-brand-50 p-6">
                        <div class="flex flex-wrap items-baseline justify-between gap-3">
                            <div>
                                <h2 class="font-display text-xl font-extrabold text-slate-900" x-text="tab.title"></h2>
                                <p class="mt-1 text-sm text-slate-600" x-show="tab.tagline" x-text="tab.tagline"></p>
                            </div>
                            <div class="text-end">
                                <span class="block text-xs text-slate-500">{{ __('site.pricing.base_price') }}</span>
                                <span class="font-display text-2xl font-black text-brand-700">
                                    <span x-text="money(tab.basePrice)"></span>
                                    <span class="text-sm font-bold">{{ __('site.pricing.currency') }}</span>
                                </span>
                            </div>
                        </div>
                        <p class="mt-4 border-t border-brand-200/70 pt-4 text-sm leading-7 text-slate-600"
                           x-show="tab.description" x-text="tab.description"></p>
                    </div>

                    {{--
                        Ready-made packages. A visitor who cannot tell which of
                        twenty modules they need gets three priced starting
                        points instead of a blank list. Built from each module's
                        package_tier in the panel, priced from the same numbers
                        as the list, and a click only ticks the modules — they
                        can still add or drop any of them below. Hidden until the
                        admin puts at least one module in a package.
                    --}}
                    <div x-show="packages.length" x-cloak>
                        <h2 class="font-display text-lg font-extrabold text-slate-900">{{ __('site.pricing.packages_heading') }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ __('site.pricing.packages_sub') }}</p>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            <template x-for="p in packages" :key="p.tier">
                                <button type="button" @click="applyPackage(p)"
                                        class="relative flex flex-col border bg-white p-5 text-start transition hover:border-brand-500"
                                        :class="packageOn(p) ? 'border-brand-600 ring-2 ring-brand-600' : 'border-slate-200'">
                                    <span x-show="p.tier === 2 && packages.length === 3"
                                          class="absolute -top-2.5 start-4 bg-amber-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ __('site.pricing.package_recommended') }}</span>
                                    <span class="font-display text-lg font-extrabold text-slate-900" x-text="packageNames[p.tier]"></span>
                                    <span class="mt-1 text-xs text-slate-500"
                                          x-text="p.ids.length ? packageModules.replace(':count', money(p.ids.length)) : @js(__('site.pricing.package_base_only'))"></span>
                                    <span class="mt-4 font-display text-xl font-black text-brand-700">
                                        <span x-text="money(p.total)"></span>
                                        <span class="text-xs font-bold">{{ __('site.pricing.currency') }}</span>
                                    </span>
                                    <span class="mt-3 text-xs font-bold"
                                          :class="packageOn(p) ? 'text-brand-700' : 'text-slate-400'"
                                          x-text="packageOn(p) ? @js(__('site.pricing.package_picked')) : @js(__('site.pricing.package_pick'))"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Groups of modules --}}
                    <template x-for="g in tab.groups" :key="g.id">
                        <div class="border border-slate-200 bg-white">
                            <header class="flex items-center gap-2.5 border-b border-slate-200 bg-slate-50/70 px-5 py-3.5">
                                <svg x-show="iconPath(g.icon)" class="h-5 w-5 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="iconPath(g.icon)"/>
                                </svg>
                                <h3 class="font-bold text-slate-800" x-text="g.title"></h3>
                                <span class="ms-auto text-xs text-slate-400"
                                      x-text="countIn(g) + ' / ' + g.features.length"></span>
                            </header>

                            <div class="divide-y divide-slate-100">
                                <template x-for="f in g.features" :key="f.id">
                                    {{--
                                        The whole row is the label, so the hit area is the
                                        full width rather than a 16px box. Included rows are
                                        not clickable — they are part of the base price.
                                    --}}
                                    <label class="flex cursor-pointer items-start gap-3.5 px-5 py-4 transition"
                                           :class="f.included
                                               ? 'cursor-default bg-slate-50/40'
                                               : (isOn(f) ? 'bg-brand-50/60' : 'hover:bg-slate-50')">
                                        <input type="checkbox"
                                               class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer border-slate-300 text-brand-600 focus:ring-brand-500 disabled:cursor-default disabled:opacity-60"
                                               :checked="f.included || isOn(f)"
                                               :disabled="f.included"
                                               @change="toggle(f)">

                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <span class="font-semibold text-slate-800" x-text="f.title"></span>
                                                <span x-show="f.included"
                                                      class="bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700"
                                                      x-text="@js(__('site.pricing.included_badge'))"></span>
                                            </span>
                                            <span x-show="f.description"
                                                  class="mt-1 block text-sm leading-6 text-slate-500"
                                                  x-text="f.description"></span>
                                        </span>

                                        <span class="shrink-0 text-end text-sm font-bold"
                                              :class="f.included || f.priceType === 'free' ? 'text-emerald-600' : 'text-slate-700'">
                                            <template x-if="f.included || f.priceType === 'free'">
                                                <span>{{ __('site.pricing.free') }}</span>
                                            </template>
                                            <template x-if="! f.included && f.priceType !== 'free'">
                                                <span>
                                                    <span x-show="f.priceType === 'from'" class="text-xs font-normal text-slate-400">{{ __('site.pricing.from_price') }}</span>
                                                    <span x-text="money(f.price)"></span>
                                                </span>
                                            </template>
                                        </span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{--
                        Sits at the end of the list, where a visitor has just
                        finished reading everything on offer and is most likely
                        to notice what is missing. It opens the same form and
                        focuses the free-text box, so the thought does not have
                        to survive a hunt for where to put it.
                    --}}
                    <button type="button" @click="openForm('custom')"
                            class="flex w-full items-center gap-4 border border-dashed border-slate-300 bg-white p-5 text-start transition hover:border-brand-500 hover:bg-brand-50/40">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center bg-brand-50 text-brand-600">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold text-slate-800">{{ __('site.pricing.custom_title') }}</span>
                            <span class="mt-0.5 block text-sm leading-6 text-slate-500">{{ __('site.pricing.custom_hint') }}</span>
                        </span>
                        <span class="shrink-0 text-sm font-semibold text-brand-700">{{ __('site.pricing.custom_open') }}</span>
                    </button>
                </div>

                {{-- Running total --}}
                <aside class="lg:sticky lg:top-24">
                    <div class="border border-slate-200 bg-white">
                        <header class="border-b border-slate-200 px-5 py-4">
                            <h2 class="font-display font-extrabold text-slate-900">{{ __('site.pricing.summary') }}</h2>
                        </header>

                        {{-- The accountant panda: its face follows how much of the tab is picked --}}
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-3"
                             x-init="$watch('mood', () => { const p = $refs.panda; p.classList.remove('is-bump'); void p.offsetWidth; p.classList.add('is-bump') })">
                            <svg x-ref="panda" viewBox="0 0 200 200" class="pricing-panda h-12 w-12 shrink-0 overflow-visible" aria-hidden="true">
                                <circle cx="46" cy="52" r="25" fill="#1e293b"/>
                                <circle cx="154" cy="52" r="25" fill="#1e293b"/>
                                <ellipse cx="100" cy="110" rx="80" ry="72" fill="#fff" stroke="#1e293b" stroke-width="6"/>
                                <ellipse cx="68" cy="102" rx="19" ry="26" fill="#1e293b" transform="rotate(28 68 102)"/>
                                <ellipse cx="132" cy="102" rx="19" ry="26" fill="#1e293b" transform="rotate(-28 132 102)"/>

                                {{-- Eyes: calm, ^ ^ when pleased, wide when it gets serious --}}
                                <g x-show="mood === 'chill' || mood === 'sweat'">
                                    <circle cx="70" cy="100" r="9" fill="#fff"/><circle cx="130" cy="100" r="9" fill="#fff"/>
                                    <circle cx="71" cy="102" r="5" fill="#0f172a"/><circle cx="131" cy="102" r="5" fill="#0f172a"/>
                                </g>
                                <g x-show="mood === 'happy'" x-cloak fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round">
                                    <path d="M61 104 Q70 93 79 104"/><path d="M121 104 Q130 93 139 104"/>
                                </g>
                                <g x-show="mood === 'wow'" x-cloak>
                                    <circle cx="70" cy="100" r="13" fill="#fff"/><circle cx="130" cy="100" r="13" fill="#fff"/>
                                    <circle cx="70" cy="100" r="4" fill="#0f172a"/><circle cx="130" cy="100" r="4" fill="#0f172a"/>
                                </g>

                                <ellipse cx="50" cy="134" rx="11" ry="6.5" fill="#fda4af" opacity=".55"/>
                                <ellipse cx="150" cy="134" rx="11" ry="6.5" fill="#fda4af" opacity=".55"/>
                                <ellipse cx="100" cy="129" rx="10" ry="7" fill="#1e293b"/>

                                {{-- Mouth --}}
                                <path x-show="mood === 'chill'" d="M90 142 Q100 149 110 142" fill="none" stroke="#1e293b" stroke-width="5" stroke-linecap="round"/>
                                <path x-show="mood === 'happy'" x-cloak d="M86 140 Q100 162 114 140 Z" fill="#7f1d1d" stroke="#1e293b" stroke-width="4" stroke-linejoin="round"/>
                                <ellipse x-show="mood === 'wow'" x-cloak cx="100" cy="150" rx="8" ry="10" fill="#7f1d1d"/>
                                <path x-show="mood === 'sweat'" x-cloak d="M84 148 Q92 140 100 148 Q108 156 116 148" fill="none" stroke="#1e293b" stroke-width="5" stroke-linecap="round"/>

                                {{-- A drop of sweat --}}
                                <path x-show="mood === 'sweat'" x-cloak d="M166 70 C174 84 178 92 172 98 A9 9 0 0 1 158 90 C158 84 162 78 166 70 Z" fill="#7dd3fc" stroke="#0369a1" stroke-width="3"/>
                            </svg>
                            <p class="text-xs font-medium leading-6 text-slate-600" x-text="moodLine" aria-live="polite"></p>
                        </div>

                        <div class="space-y-3 px-5 py-4 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">{{ __('site.pricing.summary_base') }}</span>
                                <span class="font-semibold text-slate-800" x-text="money(tab.basePrice)"></span>
                            </div>

                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">
                                    {{ __('site.pricing.summary_options') }}
                                    <span class="text-slate-400" x-text="'(' + chosen.length + ')'"></span>
                                </span>
                                <span class="font-semibold text-slate-800" x-text="money(optionsTotal)"></span>
                            </div>

                            {{-- The picked modules, so the number is never a bare figure --}}
                            <ul class="max-h-56 space-y-1.5 overflow-y-auto border-t border-slate-100 pt-3"
                                x-show="chosen.length">
                                <template x-for="f in chosen" :key="f.id">
                                    <li class="flex items-start justify-between gap-3 text-xs">
                                        <span class="flex min-w-0 items-start gap-1.5 text-slate-600">
                                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                            <span class="truncate" x-text="f.title"></span>
                                        </span>
                                        <button type="button" @click="toggle(f)"
                                                class="shrink-0 text-slate-400 transition hover:text-red-600"
                                                :aria-label="@js(__('site.common.close')) + ' ' + f.title">✕</button>
                                    </li>
                                </template>
                            </ul>

                            <p x-show="! chosen.length" class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                                {{ __('site.pricing.nothing_selected') }}
                            </p>
                        </div>

                        <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
                            <div class="flex items-baseline justify-between">
                                <span class="text-sm font-bold text-slate-600">{{ __('site.pricing.summary_total') }}</span>
                                <span class="font-display text-2xl font-black text-brand-700">
                                    <span x-text="money(displayTotal)"></span>
                                    <span class="text-sm font-bold">{{ __('site.pricing.currency') }}</span>
                                </span>
                            </div>

                            <button type="button" @click="openForm()"
                                    class="btn-primary btn-pulse mt-4 w-full">
                                {{ __('site.pricing.submit') }}
                            </button>

                            <button type="button" @click="reset()"
                                    class="mt-2 w-full py-2 text-xs text-slate-400 transition hover:text-red-600">
                                {{ __('site.pricing.reset') }}
                            </button>
                        </div>
                    </div>

                    <p class="mt-3 px-1 text-xs leading-6 text-slate-400">{{ __('site.pricing.disclaimer') }}</p>
                </aside>
            </div>
        </section>

        {{-- ── Mobile bar ─────────────────────────────────────────────── --}}
        {{--
            The floating phone/WhatsApp buttons used to sit at bottom-5, which is
            level with this bar — they landed on top of the submit button. The
            first attempt kept them there and reserved a lane with pe-20, which
            fixed the overlap by taking the width away from the button instead.

            They are lifted above the bar in the <style> at the end of this file,
            so the bar gets its full width back. The footer is padded there too:
            this bar is fixed to the viewport, not to the end of the document, so
            at the bottom of the page it covered the signature line.
        --}}
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur lg:hidden print:hidden" style="bottom: var(--app-tabbar, 0px)">
            <div class="flex items-center gap-3 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <span class="block text-[11px] text-slate-400">{{ __('site.pricing.summary_total') }}</span>
                    <span class="font-display text-lg font-black text-brand-700">
                        <span x-text="money(displayTotal)"></span>
                        <span class="text-xs font-bold">{{ __('site.pricing.currency') }}</span>
                    </span>
                </div>
                <button type="button" @click="openForm()" class="btn-primary shrink-0 px-4 py-2.5 text-xs">
                    {{ __('site.pricing.submit') }}
                </button>
            </div>
        </div>
        <div class="h-20 lg:hidden" aria-hidden="true"></div>

        {{-- ── Request form (modal) ───────────────────────────────────── --}}
        <div x-show="modal" x-transition.opacity
             class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 sm:items-center sm:p-4"
             @keydown.escape.window="modal = false"
             role="dialog" aria-modal="true" style="display:none">

            <div @click.outside="modal = false"
                 x-transition
                 class="max-h-[92vh] w-full max-w-lg overflow-y-auto bg-white shadow-xl">

                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-slate-900">{{ __('site.pricing.form_title') }}</h2>
                        <p class="mt-1 text-xs leading-5 text-slate-500">{{ __('site.pricing.form_sub') }}</p>
                    </div>
                    <button type="button" @click="modal = false"
                            class="shrink-0 p-1 text-slate-400 transition hover:text-slate-700"
                            aria-label="{{ __('site.common.close') }}">✕</button>
                </header>

                {{-- What they are about to send, restated --}}
                <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
                    <span class="block text-xs font-bold text-slate-500">{{ __('site.pricing.your_selection') }}</span>
                    <p class="mt-1 text-sm font-bold text-slate-800" x-text="tab.title"></p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        <span x-text="chosen.length"></span> {{ __('site.pricing.selected_count') }}
                        <span class="mx-1">•</span>
                        <span class="font-bold text-brand-700">
                            <span x-text="money(total)"></span> {{ __('site.pricing.currency') }}
                        </span>
                    </p>
                </div>

                <form method="POST" action="{{ route('pricing.store', ['locale' => $locale]) }}" class="space-y-4 px-6 py-5">
                    @csrf
                    <input type="hidden" name="tab_id" :value="tab.id">
                    <input type="hidden" name="feature_ids" :value="selected.join(',')">
                    {{-- Honeypot: sr-only (clipped to 1px) rather than display:none, which some bots skip. Not -left-[9999px]: on a right-to-left page that widened the page to ~11000px and gave it a sideways scroll. --}}
                    <div class="sr-only" aria-hidden="true">
                        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div>
                        <label for="pr-name" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('site.pricing.form_name') }} <span class="text-red-500">*</span></label>
                        <input id="pr-name" name="name" type="text" required value="{{ old('name') }}"
                               class="w-full border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pr-phone" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('site.pricing.form_phone') }} <span class="text-red-500">*</span></label>
                        <input id="pr-phone" name="phone" type="tel" required dir="ltr" value="{{ old('phone') }}"
                               class="w-full border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Anything the catalogue does not cover. Separate from the
                         notes box so these read as a list of gaps worth adding,
                         not as general remarks. --}}
                    <div>
                        <label for="pr-custom" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('site.pricing.custom_label') }}</label>
                        <textarea id="pr-custom" name="custom_features" rows="2" x-ref="custom"
                                  placeholder="{{ __('site.pricing.custom_ph') }}"
                                  class="w-full border border-slate-300 px-3 py-2.5 text-sm placeholder:text-slate-300 focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">{{ old('custom_features') }}</textarea>
                        @error('custom_features') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pr-message" class="mb-1.5 block text-sm font-semibold text-slate-700">{{ __('site.pricing.form_message') }}</label>
                        <textarea id="pr-message" name="message" rows="3"
                                  class="w-full border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">{{ old('message') }}</textarea>
                    </div>

                    <div class="flex gap-3 pt-1">
                        <button type="submit" class="btn-primary flex-1">{{ __('site.pricing.form_send') }}</button>
                        <button type="button" @click="modal = false" class="btn-outline">{{ __('site.pricing.form_cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>

        @endif
    </div>

    {{-- Success notice after the redirect --}}
    @if (session('pricing_sent'))
        {{-- data-panda-courier: the courier panda runs on load (resources/js/panda-courier.js) --}}
        <div data-panda-courier x-data="{ show: true }" x-show="show" x-transition
             class="fixed inset-x-0 bottom-24 z-50 mx-auto w-[92%] max-w-md border border-emerald-200 bg-emerald-50 p-5 shadow-lg lg:bottom-8">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-6 w-6 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="flex-1">
                    <p class="font-bold text-emerald-900">{{ __('site.pricing.sent_title') }}</p>
                    <p class="mt-1 text-sm leading-6 text-emerald-800">{{ __('site.pricing.sent_body') }}</p>
                </div>
                <button type="button" @click="show = false" class="shrink-0 text-emerald-600 hover:text-emerald-900" aria-label="{{ __('site.common.close') }}">✕</button>
            </div>
        </div>
    @endif

    {{--
        Registered on alpine:init rather than assigned to window: this script is
        parsed while Alpine's own bundle is still deferred at the end of <body>,
        so the listener is in place before Alpine starts.
    --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('pricingCalculator', (tabs, numLocale, icons) => ({
                tabs,
                icons,
                fmt: new Intl.NumberFormat(numLocale),
                active: 0,
                selected: [],
                modal: false,

                // Shown in the total: eased towards `total` so the figure rolls
                // instead of snapping, which is what makes a click feel answered.
                displayTotal: 0,
                _raf: null,

                init() {
                    // ?tab=shop lets a campaign link open straight on one tab.
                    const wanted = new URLSearchParams(location.search).get('tab');
                    const found = this.tabs.findIndex(t => t.slug === wanted);
                    this.active = found >= 0 ? found : 0;

                    this.applyDefaults();
                    this.displayTotal = this.total;
                    this.$watch('total', v => this.rollTo(v));

                    // Re-opening the modal after a validation error would lose the
                    // visitor's place, so a failed submit reopens it.
                    if (@js($errors->any())) this.modal = true;
                },

                get tab() { return this.tabs[this.active]; },

                get features() { return this.tab.groups.flatMap(g => g.features); },

                /** Picked, billable, in display order. */
                get chosen() {
                    return this.features.filter(f => !f.included && this.selected.includes(f.id));
                },

                get optionsTotal() {
                    return this.chosen.reduce((sum, f) => sum + f.price, 0);
                },

                get total() { return this.tab.basePrice + this.optionsTotal; },

                /** The accountant panda's face: how much of this tab's extras are picked. */
                get mood() {
                    const optional = this.features.filter(f => !f.included).length;
                    const share = optional ? this.chosen.length / optional : 0;

                    if (! this.chosen.length) return 'chill';
                    if (share < 0.4) return 'happy';
                    if (share < 0.75) return 'wow';
                    return 'sweat';
                },

                get moodLine() { return @js(__('site.fun.pricing_moods'))[this.mood]; },

                packageNames: @js(__('site.pricing.package_names')),
                packageModules: @js(__('site.pricing.package_modules')),

                /**
                 * The ready-made packages for this tab: each holds the modules
                 * whose tier is at or below its own. A tier that would add
                 * nothing to the one before it is skipped, so two identical
                 * cards never sit side by side.
                 */
                get packages() {
                    const tiered = this.features.filter(f => !f.included && f.tier);
                    if (!tiered.length) return [];

                    const out = [];
                    for (const tier of [1, 2, 3]) {
                        const picks = tiered.filter(f => f.tier <= tier);
                        if (out.length && out[out.length - 1].ids.length === picks.length) continue;
                        out.push({
                            tier,
                            ids: picks.map(f => f.id),
                            total: this.tab.basePrice + picks.reduce((sum, f) => sum + f.price, 0),
                        });
                    }
                    return out;
                },

                packageOn(p) {
                    return this.selected.length === p.ids.length && p.ids.every(id => this.selected.includes(id));
                },

                applyPackage(p) { this.selected = [...p.ids]; },

                iconPath(key) { return this.icons[key] || ''; },

                money(n) { return this.fmt.format(Math.round(n)); },

                isOn(f) { return this.selected.includes(f.id); },

                countIn(group) {
                    return group.features.filter(f => f.included || this.isOn(f)).length;
                },

                toggle(f) {
                    if (f.included) return;
                    const i = this.selected.indexOf(f.id);
                    i === -1 ? this.selected.push(f.id) : this.selected.splice(i, 1);
                },

                applyDefaults() {
                    this.selected = this.features.filter(f => f.checked && !f.included).map(f => f.id);
                },

                selectTab(i) {
                    if (i === this.active) return;
                    this.active = i;
                    // Module ids are not shared between tabs, so carrying the old
                    // selection over would leave the total counting nothing.
                    this.applyDefaults();

                    const url = new URL(location.href);
                    url.searchParams.set('tab', this.tab.slug);
                    history.replaceState(null, '', url);
                },

                reset() { this.applyDefaults(); },

                /** `focus` picks which field gets the caret: 'custom' when the
                 *  visitor arrived via the "something else?" card. */
                openForm(focus = 'name') {
                    this.modal = true;
                    this.$nextTick(() => {
                        const id = focus === 'custom' ? '#pr-custom' : '#pr-name';
                        this.$el.querySelector(id)?.focus();
                    });
                },

                rollTo(target) {
                    cancelAnimationFrame(this._raf);

                    // Respect the same setting the CTA animations honour.
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        this.displayTotal = target;
                        return;
                    }

                    const from = this.displayTotal;
                    const start = performance.now();
                    const step = now => {
                        const p = Math.min((now - start) / 450, 1);
                        const eased = 1 - Math.pow(1 - p, 3);
                        this.displayTotal = from + (target - from) * eased;
                        if (p < 1) this._raf = requestAnimationFrame(step);
                    };
                    this._raf = requestAnimationFrame(step);
                },
            }));
        });
    </script>

    {{--
        Page-scoped, because the sticky total bar only exists here.

        Both rules describe the same fact — a bar roughly 68px tall is pinned to
        the bottom of the viewport on phones — so both are driven by one custom
        property. Change --pricing-bar once and the buttons and the footer stay
        in step; two hand-tuned numbers would drift apart the first time the bar
        changed height.
    --}}
    <style>
        @media (max-width: 1023px) {
            :root { --pricing-bar: 4.25rem; }

            /* Clear of the bar rather than centred on it. */
            .site-floating-contact {
                bottom: calc(var(--pricing-bar) + var(--app-tabbar, 0px) + 0.75rem);
            }

            /* The bar is fixed to the viewport, not to the end of the document,
               so without this it sits over the last line of the footer. */
            footer {
                padding-bottom: calc(var(--pricing-bar) + var(--app-tabbar, 0px) + 1rem);
            }
        }
    </style>
@endsection
