@extends('layouts.app')

{{--
    مطب یار — product page (MatabyarController). Persian only, so the copy is
    written here rather than in the lang files. Images are real screenshots
    of the clean demo install (sample doctor, sample patients).
--}}

@php
    $img = fn (string $name) => asset("images/matabyar/{$name}.webp");
    $faNum = fn ($n) => \App\Support\Digits::localize($n, 'fa');
@endphp

@section('content')
    {{-- ── Hero ──────────────────────────────────────────────────────── --}}
    <section class="relative overflow-hidden bg-slate-900 text-white">
        <div class="absolute inset-0 opacity-20"
             style="background-image:linear-gradient(to right, rgb(var(--brand-700)) 1px, transparent 1px),linear-gradient(to bottom, rgb(var(--brand-700)) 1px, transparent 1px);background-size:64px 64px"></div>
        <div class="container-site relative grid items-center gap-10 py-16 lg:grid-cols-12 lg:py-24">
            <div class="lg:col-span-6">
                <span class="inline-block border border-brand-400/40 bg-brand-500/10 px-3 py-1 text-xs font-bold text-brand-200">محصول بامبو وب برای پزشکان</span>
                <h1 class="mt-5 text-3xl font-black leading-tight sm:text-4xl lg:text-5xl lg:leading-tight">
                    مطب یار؛ مطب تو، شبانه‌روز نوبت می‌دهد
                </h1>
                <p class="mt-5 max-w-xl text-lg leading-8 text-slate-300">
                    سایت اختصاصی پزشک با نام و برند خودت، روی دامنه‌ی خودت: نوبت‌دهی و پیش‌پرداخت آنلاین، ورود پیامکی بیمار، پیامک یادآوری و پنل منشی‌ها — همه یک‌جا.
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a href="#order" class="btn-primary btn-pulse">سفارش و مشاوره</a>
                    <a href="{{ $demoUrl }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 border border-white/30 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">
                        دیدن دمو
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div>
            </div>
            <div class="lg:col-span-6">
                <img src="{{ $img('booking') }}" alt="رزرو آنلاین نوبت در مطب یار در سه مرحله، روی گوشی" width="1400" height="875"
                     class="w-full shadow-2xl ring-1 ring-white/10" fetchpriority="high">
            </div>
        </div>
    </section>

    {{-- ── Why ───────────────────────────────────────────────────────── --}}
    <section class="border-b border-slate-200 bg-white py-16 lg:py-20">
        <div class="container-site">
            @include('partials.section-head', [
                'title' => 'چرا سایت اختصاصی، نه سامانه‌ی عمومی؟',
                'sub' => 'در سامانه‌های عمومی نوبت‌دهی، بیمار تو کنار ده پزشک دیگر دیده می‌شود. اینجا فقط تو را می‌بیند.',
            ])
            <div class="mt-10 grid gap-5 sm:grid-cols-3">
                @foreach ([
                    ['بیمار فقط تو را می‌بیند', 'عکس، رزومه، خدمات، نمونه‌کارها و رضایت بیماران خودت؛ با نام و رنگ خودت، روی دامنه‌ی خودت.', 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0A17.9 17.9 0 0112 21.75c-2.7 0-5.2-.6-7.5-1.65z'],
                    ['منشی کمتر پشت تلفن', 'بیمار ساعت خالی را خودش در تقویم می‌بیند و رزرو می‌کند؛ ساعت انتخاب‌شده تا پرداخت برایش نگه داشته می‌شود.', 'M2.25 6.75c0 8.28 6.72 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.37c0-.52-.35-.97-.85-1.09l-4.42-1.1c-.44-.11-.9.05-1.17.41l-.97 1.3a1.13 1.13 0 01-1.21.38 12.04 12.04 0 01-7.14-7.14 1.13 1.13 0 01.38-1.21l1.3-.97c.36-.27.52-.73.41-1.17l-1.1-4.42a1.13 1.13 0 00-1.09-.85H4.5A2.25 2.25 0 002.25 4.5v2.25z'],
                    ['نوبت‌هایی که جدی گرفته می‌شوند', 'پیش‌پرداخت یا پرداخت کامل آنلاین، پیامک تأیید و یادآوری روز قبل؛ لغو و جابه‌جایی هم فقط تا مهلتی که خودت تعیین می‌کنی.', 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z'],
                ] as [$title, $text, $icon])
                    <div class="card p-6">
                        <div class="mb-3 flex h-11 w-11 items-center justify-center bg-brand-50 text-brand-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        </div>
                        <h3 class="mb-1 font-bold text-slate-900">{{ $title }}</h3>
                        <p class="text-sm leading-7 text-slate-500">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ── How booking works ─────────────────────────────────────────── --}}
    <section class="border-b border-slate-200 bg-slate-50 py-16 lg:py-20">
        <div class="container-site">
            @include('partials.section-head', [
                'title' => 'رزرو نوبت در پنج قدم',
                'sub' => 'چیزی که بیمار تو تجربه می‌کند؛ بدون ثبت‌نام و بدون رمز عبور.',
            ])
            <ol class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ([
                    ['نوع نوبت', 'ویزیت حضوری، مشاوره‌ی تلفنی یا هر نوعی که تعریف کرده‌ای.'],
                    ['روز و ساعت', 'ساعت‌های خالی را در تقویم می‌بیند و انتخاب می‌کند.'],
                    ['ورود پیامکی', 'با شماره‌ی موبایل و کد یک‌بارمصرف؛ بدون رمز.'],
                    ['پرداخت آنلاین', 'پیش‌پرداخت یا کل مبلغ؛ نوبت همان لحظه قطعی می‌شود.'],
                    ['پیامک یادآوری', 'پیامک تأیید، و روز قبل از نوبت پیامک یادآوری.'],
                ] as $i => [$title, $text])
                    <li class="card relative bg-white p-5">
                        <span class="absolute end-4 top-3 text-3xl font-black text-brand-100">{{ $faNum($i + 1) }}</span>
                        <h3 class="font-bold text-slate-900">{{ $title }}</h3>
                        <p class="mt-1 text-sm leading-7 text-slate-500">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ── Features, each beside a real screenshot ───────────────────── --}}
    <section class="bg-white py-16 lg:py-20">
        <div class="container-site space-y-16 lg:space-y-24">
            @foreach ([
                ['home', 'صفحه‌ی اول مطب یار در لپ‌تاپ', 'سایت معرفی حرفه‌ای پزشک', [
                    'صفحه‌ی اول تمام‌صفحه با ویدیو یا عکس (عکس جدا برای موبایل)',
                    'معرفی پزشک، خدمات با ویدیو و گالری، نمونه‌کارها و رضایت بیماران',
                    'سه زبان فارسی، عربی و انگلیسی، با صفحه‌ی ویژه‌ی بیماران خارج از کشور',
                    'سئوی کامل و طراحی سبک و سریع برای موبایل',
                ]],
                ['patient', 'پنل بیمار در مطب یار: نوبت‌ها و فایل‌ها', 'پنل بیمار', [
                    'ورود با شماره‌ی موبایل و کد یک‌بارمصرف',
                    'دیدن، لغو و جابه‌جایی نوبت‌ها تا مهلتی که تعیین کرده‌ای',
                    'دریافت امن و خصوصی فایل‌ها و جواب آزمایش‌ها از مطب',
                    'ثبت رضایت و نظر بعد از ویزیت',
                ]],
                ['dashboard', 'داشبورد مدیریت مطب یار', 'پنل پزشک و منشی‌ها', [
                    'داشبورد روزانه: نوبت‌های امروز، کارهای منتظر و گزارش مالی',
                    'تقویم نوبت‌ها و ثبت نوبت حضوری یا تلفنی توسط منشی',
                    'چند منشی با دسترسی جدا، و گزارش کارهای هر نفر',
                    'مدیریت همه‌ی محتوای سایت، بدون نیاز به برنامه‌نویس',
                ]],
            ] as $i => [$image, $alt, $title, $points])
                <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-14">
                    <img src="{{ $img($image) }}" alt="{{ $alt }}" width="1400" height="875" loading="lazy"
                         class="w-full ring-1 ring-slate-200 {{ $i % 2 ? 'lg:order-2' : '' }}">
                    <div>
                        <h2 class="text-2xl font-black text-slate-900 lg:text-3xl">{{ $title }}</h2>
                        <ul class="mt-6 space-y-3">
                            @foreach ($points as $point)
                                <li class="flex items-start gap-2.5 leading-7 text-slate-600">
                                    <span class="mt-1 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach

            <div class="grid gap-6 sm:grid-cols-2">
                <figure>
                    <img src="{{ $img('calendar') }}" alt="تقویم هفتگی نوبت‌ها در پنل مطب یار" width="1400" height="875" loading="lazy" class="w-full ring-1 ring-slate-200">
                    <figcaption class="mt-2 text-sm text-slate-500">تقویم هفتگی نوبت‌ها</figcaption>
                </figure>
                <figure>
                    <img src="{{ $img('languages') }}" alt="صفحه‌ی بیماران خارجی مطب یار به سه زبان" width="1400" height="875" loading="lazy" class="w-full ring-1 ring-slate-200">
                    <figcaption class="mt-2 text-sm text-slate-500">صفحه‌ی بیماران خارجی به فارسی، انگلیسی و عربی</figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- ── Demo ──────────────────────────────────────────────────────── --}}
    <section class="border-y border-slate-200 bg-slate-50 py-14">
        <div class="container-site flex flex-col items-center gap-5 text-center">
            <h2 class="text-2xl font-black text-slate-900">قبل از تصمیم، خودت امتحانش کن</h2>
            <p class="max-w-2xl leading-8 text-slate-600">دموی مطب یار با یک پزشک و بیماران نمونه بالاست. مثل بیمار نوبت بگیر و ببین همه‌چیز چطور کار می‌کند.</p>
            <a href="{{ $demoUrl }}" target="_blank" rel="noopener" class="btn-outline">باز کردن دمو</a>
        </div>
    </section>

    {{-- ── Order: pick the add-ons, then the request form ────────────── --}}
    <section id="order" class="scroll-mt-24 bg-white py-16 lg:py-20">
        <div class="container-site">
            @include('partials.section-head', [
                'title' => 'سفارش مطب یار',
                'sub' => 'نصب، راه‌اندازی و برندسازی با نام خودت همیشه همراهش است. بقیه را خودت انتخاب کن؛ هر چه را خودت داری، تیکش را بردار.',
            ])

            @if (session('pricing_sent'))
                <div class="mt-8 border border-emerald-200 bg-emerald-50 p-5 text-emerald-900">
                    <p class="font-bold">{{ __('site.pricing.sent_title') }}</p>
                    <p class="mt-1 text-sm leading-6">{{ __('site.pricing.sent_body') }}</p>
                </div>
            @endif

            @if ($offer)
                <div x-data="{
                        base: {{ $offer['basePrice'] }},
                        options: @js($offer['options']),
                        selected: @js(collect($offer['options'])->filter(fn ($o) => $o['checked'] && ! $o['included'])->pluck('id')->values()),
                        fmt: new Intl.NumberFormat('fa-IR'),
                        init() {
                            const old = @js(old('feature_ids'));
                            if (old) this.selected = old.split(',').map(Number).filter(Boolean);
                        },
                        isOn(o) { return o.included || this.selected.includes(o.id); },
                        toggle(o) {
                            if (o.included) return;
                            const i = this.selected.indexOf(o.id);
                            i === -1 ? this.selected.push(o.id) : this.selected.splice(i, 1);
                        },
                        {{-- Figures show only once a base price is set in the panel; until then it is «تماس بگیرید». --}}
                        get priced() { return this.base > 0; },
                        get total() {
                            return this.base + this.options.filter(o => !o.included && this.selected.includes(o.id)).reduce((s, o) => s + o.price, 0);
                        },
                        money(n) { return this.fmt.format(n); },
                     }"
                     class="mt-10 grid items-start gap-8 lg:grid-cols-5">

                    <div class="divide-y divide-slate-100 border border-slate-200 lg:col-span-3">
                        <template x-for="o in options" :key="o.id">
                            <label class="flex items-start gap-3.5 px-5 py-4 transition"
                                   :class="o.included ? 'cursor-default bg-slate-50/60' : (isOn(o) ? 'cursor-pointer bg-brand-50/60' : 'cursor-pointer hover:bg-slate-50')">
                                <input type="checkbox" class="mt-0.5 h-5 w-5 shrink-0 border-slate-300 text-brand-600 focus:ring-brand-500 disabled:opacity-60"
                                       :checked="isOn(o)" :disabled="o.included" @change="toggle(o)">
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-slate-800" x-text="o.title"></span>
                                        <span x-show="o.included" class="bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700">همراه سفارش</span>
                                    </span>
                                    <span x-show="o.description" class="mt-1 block text-sm leading-6 text-slate-500" x-text="o.description"></span>
                                </span>
                                <span x-show="priced && !o.included && o.price > 0" class="shrink-0 text-sm font-bold text-slate-700">
                                    <span x-show="o.priceType === 'from'" class="text-xs font-normal text-slate-400">{{ __('site.pricing.from_price') }}</span>
                                    <span x-text="money(o.price)"></span>
                                </span>
                            </label>
                        </template>
                    </div>

                    <div class="border border-slate-200 bg-slate-50 p-6 lg:sticky lg:top-24 lg:col-span-2">
                        <div class="flex items-baseline justify-between gap-3 border-b border-slate-200 pb-4">
                            <span class="text-sm font-bold text-slate-600">قیمت</span>
                            <span x-show="priced" class="font-display text-2xl font-black text-brand-700">
                                <span x-text="money(total)"></span> <span class="text-xs font-bold">{{ __('site.pricing.currency') }}</span>
                            </span>
                            <span x-show="!priced" class="text-lg font-black text-brand-700">تماس بگیرید</span>
                        </div>
                        <p x-show="!priced" class="mt-3 text-xs leading-6 text-slate-500">گزینه‌ها را انتخاب کن و فرم را بفرست؛ قیمت دقیق را با توجه به انتخاب‌هایت تلفنی اعلام می‌کنیم.</p>

                        <form method="POST" action="{{ route('pricing.store', ['locale' => 'fa']) }}" class="mt-5 space-y-4">
                            @csrf
                            <input type="hidden" name="tab_id" value="{{ $offer['id'] }}">
                            <input type="hidden" name="return_to" value="matabyar">
                            <input type="hidden" name="feature_ids" :value="selected.join(',')">
                            <div class="sr-only" aria-hidden="true">
                                <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                            </div>

                            <div>
                                <label for="mb-name" class="mb-1.5 block text-sm font-semibold text-slate-700">نام و نام خانوادگی / نام مطب <span class="text-red-500">*</span></label>
                                <input id="mb-name" name="name" type="text" required value="{{ old('name') }}"
                                       class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="mb-phone" class="mb-1.5 block text-sm font-semibold text-slate-700">شماره‌ی تماس <span class="text-red-500">*</span></label>
                                <input id="mb-phone" name="phone" type="tel" required dir="ltr" value="{{ old('phone') }}"
                                       class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">
                                @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="mb-message" class="mb-1.5 block text-sm font-semibold text-slate-700">تخصص و توضیحات (اختیاری)</label>
                                <textarea id="mb-message" name="message" rows="3" placeholder="مثلاً: متخصص پوست، تهران؛ دامنه دارم."
                                          class="w-full border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500">{{ old('message') }}</textarea>
                            </div>
                            <button type="submit" class="btn-primary w-full">ارسال درخواست</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="mt-10 text-center">
                    <a href="{{ route('quote', ['locale' => 'fa']) }}" class="btn-primary">درخواست مشاوره</a>
                </div>
            @endif
        </div>
    </section>

    {{-- ── FAQ ───────────────────────────────────────────────────────── --}}
    <section class="border-t border-slate-200 bg-slate-50 py-16 lg:py-20">
        <div class="container-site max-w-3xl">
            @include('partials.section-head', ['title' => 'سؤال‌های رایج'])
            <div class="mt-8 divide-y divide-slate-200 border border-slate-200 bg-white">
                @foreach ([
                    ['دامنه و هاست ندارم؛ مشکلی نیست؟', 'نه. گزینه‌ی «هاست و دامنه» را تیک بزن تا خرید و راه‌اندازی‌اش با ما باشد. اگر داری، همان را استفاده می‌کنیم.'],
                    ['پنل پیامک ندارم؛ سایت کار می‌کند؟', 'بله. تا وقتی پنل پیامک وصل نشده، مطب یار در حالت تست کار می‌کند و کدهای ورود بیماران در پنل مدیریت نشان داده می‌شود. هر وقت خواستی، پنل کاوه‌نگار را وصل می‌کنیم.'],
                    ['پرداخت آنلاین با چه درگاهی است؟', 'درگاه زرین‌پال؛ پول مستقیم به حساب خودت واریز می‌شود.'],
                    ['اطلاعات بیماران دست کیست؟', 'سایت روی هاست و دامنه‌ی خودت نصب می‌شود و اطلاعات بیماران فقط مال مطب توست. فایل‌های بیماران هم خصوصی نگه داشته می‌شوند و فقط خود بیمار و مطب به آن‌ها دسترسی دارند.'],
                    ['بعداً خودم می‌توانم متن‌ها و عکس‌ها را عوض کنم؟', 'بله. همه‌ی محتوای سایت، به سه زبان، از پنل مدیریت عوض می‌شود. اگر نخواهی درگیرش شوی، گزینه‌ی «تغییرات محتوا» را انتخاب کن.'],
                    ['سورس کد را هم می‌فروشید؟', 'بله. برای برنامه‌نویس‌ها و طراح‌های سایت، نسخه‌ی کامل اسکریپت لاراول هم در دسترس است. فرم بالا را بفرست و در توضیحات بنویس «سورس».'],
                ] as [$q, $a])
                    <details class="group p-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-slate-800">
                            {{ $q }}
                            <svg class="h-5 w-5 shrink-0 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </summary>
                        <p class="mt-3 leading-8 text-slate-600">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ── Closing call to action ─────────────────────────────────────── --}}
    <section class="bg-brand-700">
        <div class="container-site px-8 py-14 text-center text-white">
            <h2 class="text-2xl font-extrabold sm:text-3xl">مطب خودت را آنلاین کن</h2>
            <p class="mx-auto mt-3 max-w-2xl text-brand-100">گزینه‌هایت را انتخاب کن و درخواست بفرست؛ معمولاً کمتر از ۲۴ ساعت تماس می‌گیریم.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="#order" class="inline-flex bg-white px-6 py-3 text-sm font-bold text-brand-700 transition hover:bg-brand-50">سفارش و مشاوره</a>
                <a href="{{ $demoUrl }}" target="_blank" rel="noopener" class="inline-flex border border-white/40 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">دیدن دمو</a>
            </div>
        </div>
    </section>
@endsection
