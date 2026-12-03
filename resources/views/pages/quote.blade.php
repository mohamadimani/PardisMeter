@extends('layouts.app')

@php
    use App\Support\SiteSettings;
    $locale = app()->getLocale();
    $dir = \App\Support\Locales::direction($locale);
    $phone = SiteSettings::get('contact_phone');
    $whatsapp = SiteSettings::get('contact_whatsapp');
@endphp

@push('livewire', 1)

@section('content')
    <section class="border-b border-slate-100 bg-slate-50">
        <div class="container-site py-12">
            <nav class="mb-3 text-sm text-slate-400" aria-label="{{ __('site.common.breadcrumb') }}">
                <a href="{{ route('home', ['locale' => $locale]) }}" class="hover:text-brand-700">{{ __('site.nav.home') }}</a>
                <span class="mx-1">/</span><span class="text-slate-600">{{ __('site.quote.title') }}</span>
            </nav>
            <h1 class="text-3xl font-black text-slate-900">{{ __('site.quote.title') }}</h1>
            <p class="mt-2 max-w-2xl text-slate-500">{{ __('site.quote.subtitle') }}</p>
        </div>
    </section>

    {{-- How to order — 3 steps --}}
    <section class="container-site pt-12">
        <div class="grid gap-5 sm:grid-cols-3">
            @foreach ([
                ['1', __('site.order.step1_title'), __('site.order.step1_desc'), 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                ['2', __('site.order.step2_title'), __('site.order.step2_desc'), 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
                ['3', __('site.order.step3_title'), __('site.order.step3_desc'), 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4'],
            ] as [$num, $title, $desc, $icon])
                <div class="card relative p-6">
                    <span class="absolute {{ $dir === 'rtl' ? 'left-5' : 'right-5' }} top-5 text-4xl font-black text-brand-100">{{ $num }}</span>
                    <div class="mb-3 flex h-11 w-11 items-center justify-center bg-brand-50 text-brand-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    </div>
                    <h3 class="mb-1 font-bold text-slate-900">{{ $title }}</h3>
                    <p class="text-sm leading-7 text-slate-500">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="container-site grid gap-8 py-12 lg:grid-cols-5">
        {{-- Quick direct contact --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="bg-brand-700 p-6 text-white">
                <h2 class="text-lg font-bold">{{ __('site.quote.direct_title') }}</h2>
                <p class="mt-1 text-sm text-brand-100">{{ __('site.quote.direct_body') }}</p>
                <div class="mt-4 space-y-2.5">
                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="flex items-center gap-3 bg-white/10 px-4 py-3 text-sm font-semibold transition hover:bg-white/20">
                            <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            <span dir="ltr">{{ __('site.contact.whatsapp') }}</span>
                        </a>
                    @endif
                    @if ($phone)
                        <a href="tel:{{ \App\Support\Phone::firstTel($phone) }}" class="flex items-center gap-3 bg-white/10 px-4 py-3 text-sm font-semibold transition hover:bg-white/20">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span dir="ltr">{{ $phone }}</span>
                        </a>
                    @endif
                </div>

                {{-- Social accounts, shared by the view composer in AppServiceProvider.
                     On the brand background the icons are drawn in white rather than
                     the light card treatment used on the contact page. --}}
                @if (! empty($socialLinks) && $socialLinks->isNotEmpty())
                    <div class="mt-5 border-t border-white/20 pt-5">
                        <span class="block text-xs text-brand-100">{{ __('site.contact.social') }}</span>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($socialLinks as $social)
                                <a href="{{ $social->url }}" target="_blank" rel="noopener noreferrer"
                                   title="{{ $social->displayLabel() }}"
                                   class="flex h-10 w-10 items-center justify-center bg-white/10 text-white transition hover:bg-white/25">
                                    @include('partials.social-icon', ['platform' => $social->platform, 'socialLink' => $social])
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Quote form --}}
        <div class="lg:col-span-3">
            <div class="card p-6 sm:p-8">
                <h2 class="mb-6 text-xl font-bold text-slate-900">{{ __('site.quote.form_title') }}</h2>
                @livewire('quote-form')
            </div>
        </div>
    </section>
@endsection
