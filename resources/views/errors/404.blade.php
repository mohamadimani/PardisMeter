@extends('layouts.app')

@php
    use App\Support\Locales;
    use App\Support\Seo;

    /*
     * A URL that matches no route never reaches SetLocale, so the app would
     * still be on its boot locale here and /en/whatever would come back in
     * Persian. The locale is read off the path instead, the same way the
     * {locale} prefix would have supplied it.
     */
    if (! request()->route()) {
        $guess = request()->segment(1);
        $locale = Locales::isEnabled($guess) ? $guess : Locales::default();

        app()->setLocale($locale);
        \Illuminate\Support\Facades\URL::defaults(['locale' => $locale]);
    }

    $locale = app()->getLocale();
    $seo = Seo::make()->title(__('site.not_found.meta_title'))->noindex();
    $digit = __('site.not_found.digit');
@endphp

@section('content')
    <script>
        /*
         * The panda: its pupils follow the pointer, and every click feeds it one
         * stalk of bamboo. The fifth one fills it up and sets off the same bamboo
         * shower as the Konami code (see resources/js/bamboo-rain.js).
         */
        window.panda404 = function () {
            return {
                lines: @js(__('site.not_found.lines')),
                fullLine: @js(__('site.not_found.full')),
                full: 5,
                fed: 0,
                munching: false,
                line: '',
                look: { x: 0, y: 0 },

                init() {
                    this.line = this.lines[0];
                    window.addEventListener('pointermove', (e) => this.track(e), { passive: true });
                },

                get happy() {
                    return this.fed >= this.full;
                },

                track(e) {
                    const r = this.$refs.face.getBoundingClientRect();
                    const dx = e.clientX - (r.left + r.width / 2);
                    const dy = e.clientY - (r.top + r.height / 2);
                    const d = Math.hypot(dx, dy) || 1;
                    const reach = Math.min(d / 150, 1) * 4;

                    this.look = { x: (dx / d) * reach, y: (dy / d) * reach };
                },

                feed() {
                    if (this.munching || this.happy) return;

                    this.munching = true;
                    this.fed++;

                    if (this.happy) {
                        this.line = this.fullLine;
                        window.bambooRain?.();
                    } else {
                        const rest = this.lines.filter((l) => l !== this.line);
                        this.line = rest[Math.floor(Math.random() * rest.length)];
                    }

                    setTimeout(() => (this.munching = false), 1100);
                },
            };
        };
    </script>

    <section x-data="panda404()" class="container-site flex flex-col items-center py-12 text-center sm:py-20">

        {{-- Speech bubble --}}
        <div class="relative mb-4 min-h-12 max-w-sm border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-700" aria-live="polite">
            <span x-text="line">{{ __('site.not_found.lines')[0] }}</span>
            <span class="absolute -bottom-2 left-1/2 h-4 w-4 -translate-x-1/2 rotate-45 border-b border-r border-slate-200 bg-white"></span>
        </div>

        {{-- 4 🐼 4 — the panda's face stands in for the zero --}}
        <div dir="ltr" class="flex items-center justify-center gap-1 sm:gap-3">
            <span class="font-display text-[7rem] font-black leading-none text-brand-600 sm:text-[11rem]" aria-hidden="true">{{ $digit }}</span>

            <button type="button" @click="feed()" x-ref="face"
                    class="panda-face group relative h-36 w-36 shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-4 sm:h-56 sm:w-56"
                    :class="{ 'is-munching': munching, 'is-happy': happy }"
                    aria-label="{{ __('site.not_found.feed') }}">
                <svg viewBox="0 0 200 200" class="h-full w-full" aria-hidden="true">
                    {{-- Ears --}}
                    <g class="panda-ears">
                        <circle cx="46" cy="50" r="25" fill="#1e293b"/>
                        <circle cx="46" cy="50" r="11" fill="#475569"/>
                        <circle cx="154" cy="50" r="25" fill="#1e293b"/>
                        <circle cx="154" cy="50" r="11" fill="#475569"/>
                    </g>

                    {{-- Head --}}
                    <ellipse cx="100" cy="110" rx="80" ry="72" fill="#fff" stroke="#1e293b" stroke-width="3"/>

                    {{-- Eye patches --}}
                    <ellipse cx="68" cy="102" rx="19" ry="26" fill="#1e293b" transform="rotate(28 68 102)"/>
                    <ellipse cx="132" cy="102" rx="19" ry="26" fill="#1e293b" transform="rotate(-28 132 102)"/>

                    {{-- Open eyes: pupils follow the pointer --}}
                    <g x-show="!happy" class="panda-eyes">
                        <circle cx="70" cy="100" r="9.5" fill="#fff"/>
                        <circle cx="130" cy="100" r="9.5" fill="#fff"/>
                        <g :transform="`translate(${look.x} ${look.y})`">
                            <circle cx="70" cy="100" r="5" fill="#0f172a"/>
                            <circle cx="130" cy="100" r="5" fill="#0f172a"/>
                            <circle cx="72" cy="98" r="1.6" fill="#fff"/>
                            <circle cx="132" cy="98" r="1.6" fill="#fff"/>
                        </g>
                    </g>

                    {{-- Happy, full eyes: ^ ^ --}}
                    <g x-show="happy" x-cloak fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round">
                        <path d="M61 103 Q70 92 79 103"/>
                        <path d="M121 103 Q130 92 139 103"/>
                    </g>

                    {{-- Cheeks --}}
                    <ellipse cx="50" cy="134" rx="11" ry="6.5" fill="#fda4af" opacity=".55"/>
                    <ellipse cx="150" cy="134" rx="11" ry="6.5" fill="#fda4af" opacity=".55"/>

                    {{-- Nose --}}
                    <ellipse cx="100" cy="129" rx="10" ry="7" fill="#1e293b"/>

                    {{-- Mouth: a smile at rest, chewing while fed --}}
                    <path x-show="!munching" d="M87 140 Q93.5 148 100 140 Q106.5 148 113 140" fill="none" stroke="#1e293b" stroke-width="3" stroke-linecap="round"/>
                    <ellipse x-show="munching" x-cloak class="panda-mouth" cx="100" cy="146" rx="8" ry="6" fill="#7f1d1d"/>

                    {{-- The bamboo stalk, shrinking into the mouth --}}
                    <g x-show="munching" x-cloak transform="rotate(-18 100 146)">
                        <g class="panda-bamboo">
                            <rect x="100" y="141" width="78" height="10" rx="3" fill="#65a30d"/>
                            <rect x="124" y="140" width="3" height="12" fill="#3f6212"/>
                            <rect x="152" y="140" width="3" height="12" fill="#3f6212"/>
                            <path d="M154 141 C160 126 174 122 184 124 C176 130 166 136 154 141 Z" fill="#84cc16"/>
                        </g>
                    </g>
                </svg>
            </button>

            <span class="font-display text-[7rem] font-black leading-none text-brand-600 sm:text-[11rem]" aria-hidden="true">{{ $digit }}</span>
        </div>

        <h1 class="mt-8 text-3xl font-extrabold text-slate-900 sm:text-4xl">{{ __('site.not_found.title') }}</h1>
        <p class="mt-4 max-w-xl leading-8 text-slate-600">{{ __('site.not_found.body') }}</p>

        {{-- Feeding: a button for those who do not think to click the panda, and a bamboo meter --}}
        <div class="mt-8 flex flex-col items-center gap-3">
            <button type="button" @click="feed()" :disabled="happy" class="btn-primary disabled:cursor-default disabled:opacity-60">
                {{ __('site.not_found.feed') }}
            </button>

            <div class="flex items-center gap-1.5" role="meter" aria-label="{{ __('site.not_found.fed') }}"
                 aria-valuemin="0" :aria-valuemax="full" :aria-valuenow="fed">
                <template x-for="i in full" :key="i">
                    <span class="h-6 w-2.5 border transition-colors duration-300"
                          :class="i <= fed ? 'border-lime-700 bg-lime-500' : 'border-slate-300 bg-slate-100'"></span>
                </template>
            </div>
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('home', ['locale' => $locale]) }}" class="btn-outline">{{ __('site.nav.home') }}</a>
            <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="btn-outline">{{ __('site.nav.projects') }}</a>
            <a href="{{ route('contact', ['locale' => $locale]) }}" class="btn-outline">{{ __('site.nav.contact') }}</a>
        </div>

        <p class="mt-12 text-xs text-slate-400">
            {{ __('site.not_found.secret') }}
            <span dir="ltr" class="font-mono tracking-widest">↑↑↓↓←→←→BA</span>
        </p>
    </section>
@endsection
