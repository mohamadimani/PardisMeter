@php use App\Support\SiteSettings; $waNum = SiteSettings::get('contact_whatsapp'); @endphp
<div>
    @if ($sent)
        <div class="border border-green-200 bg-green-50 p-6 text-center">
            <svg class="mx-auto mb-3 h-12 w-12 text-green-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h3 class="text-lg font-bold text-green-800">{{ __('site.quote.success_title') }}</h3>
            <p class="mt-1 text-sm text-green-700">{{ __('site.quote.success_body') }}</p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                @if ($waNum)
                    <a href="https://wa.me/{{ $waNum }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 bg-green-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-green-700">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        {{ __('site.quote.wa_cta') }}
                    </a>
                @endif
                <button type="button" wire:click="$set('sent', false)" class="btn-outline">{{ __('site.quote.new_request') }}</button>
            </div>
        </div>
    @else
        <form wire:submit="submit" class="space-y-5">
            {{-- Honeypot (hidden from humans) --}}
            <div class="hidden" aria-hidden="true">
                <label>وب‌سایت<input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>

            {{-- Contact block --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="qf-name" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.contact.name') }} <span class="text-rose-500">*</span></label>
                    <input id="qf-name" type="text" wire:model="name"
                           class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400 @error('name') border-rose-400 @enderror">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="qf-company" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.quote.company') }}</label>
                    <input id="qf-company" type="text" wire:model="company"
                           class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400">
                </div>
                <div>
                    <label for="qf-phone" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.contact.phone_field') }} <span class="text-rose-500">*</span></label>
                    <input id="qf-phone" type="text" wire:model="phone" dir="ltr"
                           class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400 @error('phone') border-rose-400 @enderror">
                    @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="qf-email" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.contact.email_field') }}</label>
                    <input id="qf-email" type="email" wire:model="email" dir="ltr"
                           class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400 @error('email') border-rose-400 @enderror">
                    @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <hr class="border-slate-100">

            {{-- Order block --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="qf-product" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.quote.product') }}</label>
                    @if ($productOptions->isNotEmpty())
                        <select id="qf-product" wire:model="product"
                                class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400">
                            <option value="">{{ __('site.quote.choose') }}</option>
                            @foreach ($productOptions as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                            <option value="{{ __('site.quote.other') }}">{{ __('site.quote.other') }}</option>
                        </select>
                    @else
                        <input id="qf-product" type="text" wire:model="product"
                               class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400">
                    @endif
                </div>

                <div>
                    <label for="qf-quantity" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.quote.quantity') }}</label>
                    <div class="flex gap-2">
                        <input id="qf-quantity" type="text" wire:model="quantity" inputmode="numeric"
                               class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400 @error('quantity') border-rose-400 @enderror">
                        <select wire:model="unit" aria-label="{{ __('site.quote.unit') }}"
                                class="w-32 shrink-0 border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400">
                            <option value="">{{ __('site.quote.unit') }}</option>
                            @foreach ($units as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('quantity')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="qf-packaging" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.quote.packaging') }}</label>
                    <select id="qf-packaging" wire:model="packaging"
                            class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400">
                        <option value="">{{ __('site.quote.choose') }}</option>
                        @foreach ($packagingOptions as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="qf-message" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.quote.notes') }}</label>
                <textarea id="qf-message" rows="4" wire:model="message"
                          class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400"></textarea>
            </div>

            <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ __('site.quote.submit') }}</span>
                <span wire:loading wire:target="submit">{{ __('site.contact.sending') }}</span>
            </button>
        </form>
    @endif
</div>
