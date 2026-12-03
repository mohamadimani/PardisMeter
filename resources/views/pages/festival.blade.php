@extends('layouts.app')

{{--
    Festival landing page (FestivalController, App\Models\Festival).
    Every text, price and package comes from the panel → جشنواره‌ها, so the
    next festival needs a new row, not a new view. Persian only.
--}}

@php
    $faNum = fn ($n) => \App\Support\Digits::localize($n, 'fa');
    $money = fn (int $n) => $faNum(number_format($n));
    $running = $festival->isRunning();
    $ended = $festival->hasEnded();
    $endDay = \App\Support\LocalizedDate::format($festival->ends_on, 'fa', 'd MMMM');
    $startDay = \App\Support\LocalizedDate::format($festival->starts_on, 'fa', 'd MMMM');
    $result = session('festival_result');
    $firstKey = old('package', request('package', collect($packages)->firstWhere('popular')['key'] ?? ($packages[0]['key'] ?? '')));
    $check = 'M4.5 12.75l6 6 9-13.5';
@endphp

@section('content')
    {{-- ── Hero ──────────────────────────────────────────────────────── --}}
    <section class="relative overflow-hidden bg-slate-950 text-white">
        <div class="absolute inset-0 opacity-[0.15]"
             style="background-image:radial-gradient(circle at 20% 20%, rgb(var(--brand-500)) 0, transparent 40%),radial-gradient(circle at 85% 70%, #f59e0b 0, transparent 35%)"></div>
        <div class="absolute inset-0 opacity-10"
             style="background-image:linear-gradient(to right, #fff 1px, transparent 1px),linear-gradient(to bottom, #fff 1px, transparent 1px);background-size:56px 56px"></div>

        <div class="container-site relative py-16 text-center lg:py-24">
            <span class="inline-block border border-amber-400/50 bg-amber-400/10 px-4 py-1.5 text-xs font-black tracking-wide text-amber-300">
                {{ $festival->title }}
            </span>
            <h1 class="mx-auto mt-6 max-w-4xl text-3xl font-black leading-tight sm:text-4xl lg:text-6xl lg:leading-tight">
                {{ $festival->headline ?: $festival->title }}
            </h1>
            @if ($festival->subtitle)
                <p class="mx-auto mt-5 max-w-2xl text-lg leading-8 text-slate-300">{{ $festival->subtitle }}</p>
            @endif

            @if ($running)
                <div class="mt-10" x-data="festivalCountdown({{ $festival->endsAt()->getTimestampMs() }})" x-init="start()">
                    <p class="text-sm font-bold text-slate-400">تا پایان جشنواره ({{ $endDay }})</p>
                    <div class="mt-3 flex justify-center gap-2 sm:gap-3" dir="ltr">
                        @foreach (['days' => 'روز', 'hours' => 'ساعت', 'minutes' => 'دقیقه', 'seconds' => 'ثانیه'] as $unit => $label)
                            <div class="w-[4.5rem] border border-white/15 bg-white/5 py-3 sm:w-24">
                                <div class="font-display text-3xl font-black text-amber-300 sm:text-4xl" x-text="fa({{ $unit }})">۰</div>
                                <div class="mt-1 text-xs text-slate-400">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <a href="#packages" class="btn-primary btn-pulse mt-10">دیدن پکیج‌ها</a>
            @elseif ($ended)
                <p class="mx-auto mt-10 max-w-xl border border-white/15 bg-white/5 px-5 py-4 text-slate-200">
                    این جشنواره تموم شده. برای سفارش سایت با ما تماس بگیر.
                </p>
                <a href="{{ route('contact', ['locale' => 'fa']) }}" class="btn-primary mt-6">تماس با ما</a>
            @else
                <p class="mx-auto mt-10 max-w-xl border border-white/15 bg-white/5 px-5 py-4 text-slate-200">
                    جشنواره از {{ $startDay }} شروع می‌شه.
                </p>
            @endif
        </div>
    </section>

    {{-- ── Packages ──────────────────────────────────────────────────── --}}
    <section id="packages" class="scroll-mt-20 border-b border-slate-200 bg-white py-16 lg:py-20">
        <div class="container-site">
            @include('partials.section-head', [
                'title' => 'پکیج‌های جشنواره',
                'sub' => 'سایتت رو انتخاب کن؛ همه‌ی پکیج‌ها با یک قیمت ویژه.',
                'align' => 'center',
            ])

            <div class="mt-12 grid gap-6 lg:grid-cols-3">
                @foreach ($packages as $p)
                    <div class="relative flex flex-col border bg-white p-7 {{ $p['popular'] ? 'border-brand-500 ring-2 ring-brand-500 lg:-mt-3 lg:mb-3' : 'border-slate-200' }}">
                        @if ($p['popular'])
                            <span class="absolute -top-3 start-6 bg-brand-600 px-3 py-1 text-xs font-bold text-white">پرطرفدار</span>
                        @endif
                        <h3 class="text-xl font-black text-slate-900">{{ $p['title'] }}</h3>
                        @if ($p['tagline'])
                            <p class="mt-1 text-sm text-slate-500">{{ $p['tagline'] }}</p>
                        @endif

                        <div class="mt-6 border-y border-slate-100 py-5">
                            @if ($p['old_price'] > $p['price'])
                                <div class="text-sm text-slate-400">
                                    <span class="line-through decoration-red-500 decoration-2">{{ $money($p['old_price']) }}</span> تومان
                                </div>
                            @endif
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="font-display text-3xl font-black text-brand-700 sm:text-4xl">{{ $money($p['price']) }}</span>
                                <span class="text-sm font-bold text-slate-600">تومان</span>
                            </div>
                            @if ($p['old_price'] > $p['price'])
                                <span class="mt-2 inline-block bg-red-50 px-2 py-0.5 text-xs font-bold text-red-600">
                                    {{ $faNum(round(100 - $p['price'] * 100 / $p['old_price'])) }}٪ تخفیف
                                </span>
                            @endif
                        </div>

                        <ul class="mt-5 flex-1 space-y-2.5 text-sm text-slate-700">
                            @foreach ($p['features'] as $f)
                                <li class="flex gap-2.5">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $check }}"/></svg>
                                    <span class="font-semibold">{{ $f }}</span>
                                </li>
                            @endforeach
                            @foreach ($common as $f)
                                <li class="flex gap-2.5">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $check }}"/></svg>
                                    <span>{{ $f }}</span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($running)
                            <a href="#order" data-package="{{ $p['key'] }}"
                               onclick="window.dispatchEvent(new CustomEvent('festival-pick', {detail: this.dataset.package}))"
                               class="mt-7 {{ $p['popular'] ? 'btn-primary' : 'btn-outline' }} w-full justify-center">انتخاب این پکیج</a>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="mt-8 text-center text-sm text-slate-500">
                امکانات بیشتری می‌خوای؟
                <a href="{{ route('pricing', ['locale' => 'fa']) }}" class="font-bold text-brand-700 underline-offset-4 hover:underline">صفحه‌ی قیمت‌گذاری</a>
                رو ببین یا موقع سفارش برامون بنویس.
            </p>
        </div>
    </section>

    {{-- ── Order ─────────────────────────────────────────────────────── --}}
    <section id="order" class="scroll-mt-20 border-b border-slate-200 bg-slate-50 py-16 lg:py-20">
        <div class="container-site max-w-3xl">
            @if ($result)
                @php $status = $result['status'] ?? ''; @endphp
                <div class="mb-10 border p-6 {{ $status === 'failed' ? 'border-red-200 bg-red-50' : 'border-emerald-200 bg-emerald-50' }}">
                    @if ($status === 'paid')
                        <h2 class="text-xl font-black text-emerald-800">پرداخت با موفقیت انجام شد 🎉</h2>
                        <p class="mt-2 leading-8 text-emerald-900">ممنون که به ما اعتماد کردی. به‌زودی باهات تماس می‌گیریم تا کار رو شروع کنیم.</p>
                    @elseif ($status === 'request')
                        <h2 class="text-xl font-black text-emerald-800">سفارشت ثبت شد</h2>
                        <p class="mt-2 leading-8 text-emerald-900">به‌زودی باهات تماس می‌گیریم تا مراحل بعدی رو هماهنگ کنیم.</p>
                    @else
                        <h2 class="text-xl font-black text-red-800">پرداخت انجام نشد</h2>
                        <p class="mt-2 leading-8 text-red-900">اگه مبلغی از حسابت کم شده، طبق قوانین بانک تا ۷۲ ساعت برمی‌گرده. می‌تونی دوباره امتحان کنی یا با ما تماس بگیری.</p>
                    @endif
                    <p class="mt-3 text-sm text-slate-600">
                        کد سفارش: <strong dir="ltr">{{ $result['code'] ?? '' }}</strong>
                        @if (! empty($result['ref']))
                            — کد رهگیری پرداخت: <strong dir="ltr">{{ $result['ref'] }}</strong>
                        @endif
                    </p>
                </div>
            @endif

            @if ($running && ($result['status'] ?? '') !== 'paid' && ($result['status'] ?? '') !== 'request')
                @include('partials.section-head', [
                    'title' => 'ثبت سفارش',
                    'sub' => $gateway
                        ? 'پکیج رو انتخاب کن، اطلاعاتت رو بنویس و آنلاین پرداخت کن.'
                        : 'پکیج رو انتخاب کن و اطلاعاتت رو بنویس؛ برای هماهنگی باهات تماس می‌گیریم.',
                ])

                @if (session('festival_error'))
                    <p class="mt-6 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('festival_error') }}</p>
                @endif

                <form method="POST" action="{{ route('festival.order', ['locale' => 'fa', 'slug' => $festival->slug]) }}"
                      class="mt-8 space-y-5 border border-slate-200 bg-white p-6 sm:p-8"
                      x-data="{ pkg: @js($firstKey), prices: @js(collect($packages)->pluck('price', 'key')) }"
                      @festival-pick.window="pkg = $event.detail">
                    @csrf
                    <div class="sr-only" aria-hidden="true">
                        <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold text-slate-700">پکیج <span class="text-red-500">*</span></legend>
                        <div class="grid gap-3 sm:grid-cols-3">
                            @foreach ($packages as $p)
                                <label class="flex cursor-pointer flex-col border px-4 py-3 transition"
                                       :class="pkg === @js($p['key']) ? 'border-brand-500 bg-brand-50 ring-1 ring-brand-500' : 'border-slate-300 hover:bg-slate-50'">
                                    <span class="flex items-center gap-2">
                                        <input type="radio" name="package" value="{{ $p['key'] }}" x-model="pkg" class="h-4 w-4 border-slate-300 text-brand-600 focus:ring-brand-500">
                                        <span class="font-bold text-slate-800">{{ $p['title'] }}</span>
                                    </span>
                                    <span class="mt-1 ps-6 text-xs text-slate-500">{{ $money($p['price']) }} تومان</span>
                                </label>
                            @endforeach
                        </div>
                        @error('package') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </fieldset>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="fo-name" class="mb-1.5 block text-sm font-semibold text-slate-700">نام و نام خانوادگی <span class="text-red-500">*</span></label>
                            <input id="fo-name" name="name" type="text" required value="{{ old('name') }}" autocomplete="name"
                                   class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                            @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fo-phone" class="mb-1.5 block text-sm font-semibold text-slate-700">شماره‌ی موبایل <span class="text-red-500">*</span></label>
                            <input id="fo-phone" name="phone" type="tel" required dir="ltr" value="{{ old('phone') }}" autocomplete="tel" placeholder="09xxxxxxxxx"
                                   class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                            @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="fo-business" class="mb-1.5 block text-sm font-semibold text-slate-700">نام کسب‌وکار یا برند</label>
                            <input id="fo-business" name="business_name" type="text" value="{{ old('business_name') }}"
                                   class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                        </div>
                        <div>
                            <label for="fo-domain" class="mb-1.5 block text-sm font-semibold text-slate-700">دامنه‌ی دلخواه</label>
                            <input id="fo-domain" name="domain" type="text" dir="ltr" value="{{ old('domain') }}" placeholder="mybrand.ir"
                                   class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                        </div>
                    </div>
                    <div>
                        <label for="fo-notes" class="mb-1.5 block text-sm font-semibold text-slate-700">توضیحات</label>
                        <textarea id="fo-notes" name="notes" rows="3" placeholder="هر چیزی که دوست داری ما بدونیم: حوزه‌ی کارت، سایت‌هایی که دوستشون داری، …"
                                  class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="btn-primary w-full justify-center py-3.5 text-base">
                        @if ($gateway)
                            پرداخت آنلاین
                            <span x-text="prices[pkg] ? new Intl.NumberFormat('fa-IR').format(prices[pkg]) + ' تومان' : ''"></span>
                        @else
                            ثبت سفارش
                        @endif
                    </button>
                    @if ($gateway)
                        <p class="text-center text-xs text-slate-500">پرداخت امن از طریق درگاه زرین‌پال</p>
                    @endif
                </form>
            @endif
        </div>
    </section>

    {{-- ── FAQ ───────────────────────────────────────────────────────── --}}
    @if ($faqs->isNotEmpty())
        <section class="border-b border-slate-200 bg-white py-16 lg:py-20">
            <div class="container-site max-w-3xl">
                @include('partials.section-head', ['title' => 'سؤال‌های رایج'])
                <div class="mt-8 divide-y divide-slate-200 border border-slate-200 bg-white">
                    @foreach ($faqs as $faq)
                        <details class="group p-5">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-slate-800">
                                {{ $faq['q'] }}
                                <svg class="h-5 w-5 shrink-0 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </summary>
                            <p class="mt-3 whitespace-pre-line leading-8 text-slate-600">{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ── Closing call to action ─────────────────────────────────────── --}}
    <section class="bg-slate-950">
        <div class="container-site px-8 py-14 text-center text-white">
            <h2 class="text-2xl font-extrabold sm:text-3xl">سؤالی داری؟ قبل از خرید باهامون حرف بزن</h2>
            <p class="mx-auto mt-3 max-w-2xl text-slate-300">تیم بامبو وب کنارته تا بهترین انتخاب رو داشته باشی.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @if ($running)
                    <a href="#order" class="inline-flex bg-amber-400 px-6 py-3 text-sm font-black text-slate-950 transition hover:bg-amber-300">ثبت سفارش</a>
                @endif
                <a href="{{ route('contact', ['locale' => 'fa']) }}" class="inline-flex border border-white/40 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">تماس با ما</a>
            </div>
        </div>
    </section>

    <script>
        function festivalCountdown(end) {
            return {
                days: 0, hours: 0, minutes: 0, seconds: 0,
                fa(n) { return new Intl.NumberFormat('fa-IR', { minimumIntegerDigits: 2 }).format(n); },
                start() {
                    const tick = () => {
                        let s = Math.max(0, Math.floor((end - Date.now()) / 1000));
                        this.days = Math.floor(s / 86400); s %= 86400;
                        this.hours = Math.floor(s / 3600); s %= 3600;
                        this.minutes = Math.floor(s / 60);
                        this.seconds = s % 60;
                    };
                    tick();
                    setInterval(tick, 1000);
                },
            };
        }
    </script>
@endsection
