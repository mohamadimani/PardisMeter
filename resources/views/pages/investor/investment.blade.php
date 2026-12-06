@extends('layouts.app')

@php
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $rtl = $isFa || $isAr;
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $currency = $label('تومان', 'Toman', 'تومان');
    $sqm = $label('مترمربع', 'm²', 'م²');
    $project = $investment->project;
    $statusClass = match ($investment->status) {
        'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'cancelled' => 'bg-slate-100 text-slate-500 ring-slate-200',
        default => 'bg-amber-50 text-amber-700 ring-amber-200',
    };
    $isPending = $investment->status === 'pending_payment';
@endphp

@section('content')
    <section class="bg-[#f7f9fc] py-10 sm:py-14">
        <div class="container-site">
            <a href="{{ route('investor.panel', ['locale' => $locale]) }}" class="inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
                <x-heroicon-o-arrow-right class="h-4 w-4 {{ $rtl ? '' : 'rotate-180' }}" />
                {{ $label('بازگشت به پنل', 'Back to panel', 'العودة إلى اللوحة') }}
            </a>

            @if (session('investment_created'))
                <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm leading-7 text-emerald-800">
                    {{ $label('درخواست شما با وضعیت «در انتظار پرداخت» ثبت شد. هیچ مبلغی از شما کسر نشده است.', 'Your request was saved as “Pending payment”. Nothing has been charged.', 'تم تسجيل طلبك بحالة «بانتظار الدفع». لم يُخصم أي مبلغ.') }}
                </div>
            @endif
            @if (session('investment_cancelled'))
                <div class="mt-5 rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-700">{{ $label('درخواست لغو شد.', 'The request was cancelled.', 'تم إلغاء الطلب.') }}</div>
            @endif

            <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-soft sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-slate-400">{{ $label('کد پیگیری', 'Reference code', 'رمز المتابعة') }}</p>
                        <h1 class="mt-1 text-2xl font-black text-slate-950" dir="ltr">{{ $investment->code }}</h1>
                    </div>
                    <span class="rounded-full px-3 py-1.5 text-xs font-bold ring-1 {{ $statusClass }}">{{ $investment->statusLabel($locale) }}</span>
                </div>

                <dl class="mt-6 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">{{ $label('پروژه', 'Project', 'المشروع') }}</dt>
                        <dd class="font-black text-slate-900">
                            @if ($project && $project->hasSlugIn($locale))
                                <a href="{{ $project->getUrl($locale) }}" class="text-brand-800 hover:underline">{{ $project->getTranslation('title', $locale) }}</a>
                            @else
                                {{ $project?->getTranslation('title', $locale) }}
                            @endif
                        </dd></div>
                    @if ($investment->unit)
                        <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">{{ $label('واحد', 'Unit', 'الوحدة') }}</dt><dd class="font-black text-slate-900">{{ $investment->unit->unit_number }}</dd></div>
                    @endif
                    @if ($investment->floor !== null)
                        <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">{{ $label('طبقه', 'Floor', 'الطابق') }}</dt><dd class="font-black text-slate-900">{{ $investment->floor }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">{{ $label('متراژ', 'Area', 'المساحة') }}</dt><dd class="font-black text-slate-900">{{ number_format((float) $investment->area, 2) }} {{ $sqm }}</dd></div>
                    <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">{{ $label('قیمت هر متر (ثبت‌شده)', 'Price per m² (locked)', 'سعر المتر (مثبّت)') }}</dt><dd class="font-black text-slate-900">{{ number_format($investment->price_per_meter) }} {{ $currency }}</dd></div>
                    <div class="flex justify-between gap-3 py-3"><dt class="font-bold text-slate-700">{{ $label('مبلغ', 'Amount', 'المبلغ') }}</dt><dd class="text-lg font-black text-brand-800">{{ number_format($investment->amount) }} {{ $currency }}</dd></div>
                    <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">{{ $label('تاریخ ثبت', 'Created', 'تاريخ التسجيل') }}</dt><dd class="font-bold text-slate-700" dir="ltr">{{ $investment->created_at->format('Y-m-d H:i') }}</dd></div>
                </dl>

                @if ($isPending)
                    @php $gatewayMsg = $label('درگاه پرداخت هنوز متصل نیست. این درخواست فقط ثبت شده و پس از فعال‌سازی درگاه، برای پرداخت اطلاع‌رسانی می‌شود.', 'The payment gateway is not connected yet. This request is only recorded; you will be notified once the gateway is active.', 'بوابة الدفع غير متصلة بعد. هذا الطلب مسجَّل فقط وسيتم إعلامك عند تفعيل البوابة للدفع.'); @endphp
                    <div class="mt-6 flex flex-col gap-3 sm:flex-row" x-data="{ showGatewayMsg: false }">
                        <button type="button" @click="showGatewayMsg = true" class="rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-extrabold text-white transition hover:bg-brand-700">{{ $label('پرداخت', 'Pay', 'الدفع') }}</button>
                        <form method="POST" action="{{ route('investor.investments.cancel', ['locale' => $locale, 'code' => $investment->code]) }}"
                              onsubmit="return confirm('{{ $label('این درخواست لغو شود؟', 'Cancel this request?', 'هل تريد إلغاء هذا الطلب؟') }}')">
                            @csrf
                            <button type="submit" class="rounded-xl border border-slate-200 px-6 py-3.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">{{ $label('لغو درخواست', 'Cancel request', 'إلغاء الطلب') }}</button>
                        </form>
                        <p x-show="showGatewayMsg" x-cloak x-transition class="w-full rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-6 text-amber-900 sm:order-first">{{ $gatewayMsg }}</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
