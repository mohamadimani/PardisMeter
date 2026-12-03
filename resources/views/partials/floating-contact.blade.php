@php
    use App\Support\SiteSettings;
    use App\Support\Locales;
    $fcDir = Locales::direction(app()->getLocale());
    $fcWhatsapp = SiteSettings::get('contact_whatsapp');
    $fcPhone = SiteSettings::get('contact_phone');
@endphp

{{-- site-floating-contact is a hook, not a style: pages with their own
     bottom-fixed bar (the pricing calculator) lift these buttons clear of
     it. Nothing else targets it.

     The column itself lets clicks through (pointer-events-none) so the empty
     space above the buttons, where the back-to-top panda waits while hidden,
     never blocks the page underneath. --}}
<div class="site-floating-contact pointer-events-none fixed bottom-5 z-40 flex flex-col items-center gap-3 {{ $fcDir === 'rtl' ? 'left-5' : 'right-5' }} print:hidden">
    {{-- Back-to-top panda, on top of the contact buttons --}}
    @include('partials.panda-climber')

    @if ($fcWhatsapp)
        <a href="https://wa.me/{{ $fcWhatsapp }}" target="_blank" rel="noopener"
           aria-label="{{ __('site.contact.whatsapp') }}"
           class="group pointer-events-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-500 text-white ring-1 ring-black/5 transition hover:scale-105 hover:bg-green-600">
            <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        </a>
    @endif
    @if ($fcPhone)
        @php
            // The setting may hold several numbers; the button dials the first
            // and the desktop card lists them all (App\Support\Phone).
            $fcNumbers = \App\Support\Phone::numbers($fcPhone) ?: [$fcPhone];
            $fcTel = \App\Support\Phone::tel($fcNumbers[0]);
        @endphp

        {{--
            On a phone the button dials. On a desktop, where tel: usually has
            nothing to open, it shows a card instead: the numbers, a copy button
            for each, and a QR code that dials the first one when scanned with
            a phone (resources/js/phone-card.js). The card opens towards the
            middle of the page in both directions.
        --}}
        <div class="pointer-events-auto relative" data-phone-card-root>
        <div data-phone-card hidden role="dialog" aria-label="{{ __('site.contact.phone_card_title') }}"
             class="phone-card absolute bottom-0 end-full me-3 w-64 border border-slate-200 bg-white p-4 text-center shadow-soft">
            <button type="button" data-phone-close class="absolute end-2 top-2 p-1 text-slate-400 hover:text-slate-700" aria-label="{{ __('site.common.close') }}">✕</button>
            <p class="text-xs font-semibold text-slate-500">{{ __('site.contact.phone_card_title') }}</p>
            @foreach ($fcNumbers as $fcNumber)
                <p dir="ltr" class="mt-2 font-display text-2xl font-black tracking-wide text-slate-900">{{ $fcNumber }}</p>
                <button type="button" data-phone-copy data-number="{{ $fcNumber }}" data-copied="{{ __('site.contact.phone_copied') }}"
                        class="{{ $loop->first ? 'btn-primary' : 'btn-outline' }} mt-1 w-full">{{ __('site.contact.phone_copy') }}</button>
            @endforeach
            <div data-phone-qr data-tel="tel:{{ $fcTel }}" class="phone-card-qr mx-auto mt-4 h-36 w-36 bg-slate-50"></div>
            <p class="mt-2 text-[11px] leading-5 text-slate-500">{{ __('site.contact.phone_scan') }}</p>
            <a href="tel:{{ $fcTel }}" class="mt-1 inline-block text-xs text-brand-700 underline hover:text-brand-800">{{ __('site.contact.phone_app') }}</a>
        </div>

        <a href="tel:{{ $fcTel }}" data-phone-trigger aria-haspopup="dialog" aria-expanded="false"
           aria-label="{{ __('site.contact.phone') }}"
           class="ring-phone pointer-events-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-600 text-white ring-1 ring-black/5 transition hover:scale-105 hover:bg-brand-700">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
        </a>
        </div>
    @endif
</div>
