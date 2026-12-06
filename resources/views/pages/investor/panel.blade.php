@extends('layouts.app')

@php
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $rtl = $isFa || $isAr;
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $currency = $label('تومان', 'Toman', 'تومان');
    $sqm = $label('مترمربع', 'm²', 'م²');
    $statusClass = fn ($s) => match ($s) {
        'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'cancelled' => 'bg-slate-100 text-slate-500 ring-slate-200',
        default => 'bg-amber-50 text-amber-700 ring-amber-200',
    };
@endphp

@section('content')
    <section class="bg-[#f7f9fc] py-10 sm:py-14">
        <div class="container-site">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-black tracking-[.16em] text-brand-700">{{ $label('پنل سرمایه‌گذار', 'INVESTOR PANEL', 'لوحة المستثمر') }}</p>
                    <h1 class="mt-2 text-2xl font-black text-slate-950 sm:text-3xl">{{ $label('سلام', 'Hello', 'مرحباً') }}، {{ $investor->name }}</h1>
                </div>
                <form method="POST" action="{{ route('investor.logout', ['locale' => $locale]) }}">
                    @csrf
                    <button type="submit" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">{{ $label('خروج', 'Log out', 'خروج') }}</button>
                </form>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="text-xs text-slate-500">{{ $label('تعداد درخواست‌ها', 'Total requests', 'عدد الطلبات') }}</span>
                    <strong class="mt-2 block text-2xl font-black text-slate-950">{{ number_format($totals['count']) }}</strong>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="text-xs text-slate-500">{{ $label('در انتظار پرداخت', 'Pending payment', 'بانتظار الدفع') }}</span>
                    <strong class="mt-2 block text-2xl font-black text-amber-700">{{ number_format($totals['pending_amount']) }} <small class="text-xs font-bold">{{ $currency }}</small></strong>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="text-xs text-slate-500">{{ $label('پرداخت‌شده', 'Paid', 'المدفوع') }}</span>
                    <strong class="mt-2 block text-2xl font-black text-emerald-700">{{ number_format($totals['paid_amount']) }} <small class="text-xs font-bold">{{ $currency }}</small></strong>
                    @if ($totals['paid_area'] > 0)
                        <span class="mt-1 block text-xs text-slate-500">{{ number_format($totals['paid_area'], 2) }} {{ $sqm }}</span>
                    @endif
                </div>
            </div>

            <h2 class="mt-10 text-lg font-black text-slate-950">{{ $label('سرمایه‌گذاری‌های من', 'My investments', 'استثماراتي') }}</h2>

            @if ($investments->isEmpty())
                <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm leading-7 text-slate-600">
                    {{ $label('هنوز درخواستی ثبت نکرده‌اید. یکی از پروژه‌ها را انتخاب کنید و مبلغ یا متراژ را محاسبه کنید.', 'You have no requests yet. Pick a project and calculate an amount or area.', 'ليس لديك طلبات بعد. اختر مشروعاً واحسب المبلغ أو المساحة.') }}
                    <a href="{{ route('projects.index', ['locale' => $locale]) }}" class="mt-3 inline-flex font-extrabold text-brand-700 hover:underline">{{ $label('مشاهده پروژه‌ها', 'View projects', 'عرض المشاريع') }}</a>
                </div>
            @else
                <div class="mt-4 grid gap-4">
                    @foreach ($investments as $investment)
                        <a href="{{ route('investor.investments.show', ['locale' => $locale, 'code' => $investment->code]) }}" class="block rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:shadow-soft">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="font-black text-slate-900">{{ $investment->project?->getTranslation('title', $locale) }}</h3>
                                    <span class="mt-1 block text-xs text-slate-500" dir="ltr">{{ $investment->code }} · {{ $investment->created_at->format('Y-m-d') }}</span>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $statusClass($investment->status) }}">{{ $investment->statusLabel($locale) }}</span>
                            </div>
                            <div class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                                <div><span class="block text-xs text-slate-400">{{ $label('متراژ', 'Area', 'المساحة') }}</span><strong class="text-slate-800">{{ number_format((float) $investment->area, 2) }} {{ $sqm }}</strong></div>
                                <div><span class="block text-xs text-slate-400">{{ $label('مبلغ', 'Amount', 'المبلغ') }}</span><strong class="text-slate-800">{{ number_format($investment->amount) }} {{ $currency }}</strong></div>
                                @if ($investment->unit)
                                    <div><span class="block text-xs text-slate-400">{{ $label('واحد', 'Unit', 'الوحدة') }}</span><strong class="text-slate-800">{{ $investment->unit->unit_number }}</strong></div>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
