<div>
    @if ($sent)
        <div class="border border-green-200 bg-green-50 p-6 text-center">
            <svg class="mx-auto mb-3 h-12 w-12 text-green-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h3 class="text-lg font-bold text-green-800">{{ __('site.contact.success_title') }}</h3>
            <p class="mt-1 text-sm text-green-700">{{ __('site.contact.success_body') }}</p>
            <button type="button" wire:click="$set('sent', false)" class="btn-outline mt-5">{{ __('site.contact.new_message') }}</button>
        </div>
    @else
        <form wire:submit="submit" class="space-y-5">
            {{-- Honeypot (hidden from humans) --}}
            <div class="hidden" aria-hidden="true">
                <label>وب‌سایت<input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="cf-name" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.contact.name') }} <span class="text-rose-500">*</span></label>
                    <input id="cf-name" type="text" wire:model="name"
                           class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400 @error('name') border-rose-400 @enderror">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cf-phone" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.contact.phone_field') }}</label>
                    <input id="cf-phone" type="text" wire:model="phone" dir="ltr"
                           class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400 @error('phone') border-rose-400 @enderror">
                    @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                {{-- No email field: replies go by phone. The email property stays
                     on the component (nullable) so older messages are untouched. --}}
                <div class="sm:col-span-2">
                    <label for="cf-subject" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.contact.subject') }}</label>
                    <input id="cf-subject" type="text" wire:model="subject"
                           class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400">
                    @error('subject')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="cf-message" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('site.contact.message') }} <span class="text-rose-500">*</span></label>
                <textarea id="cf-message" rows="5" wire:model="message"
                          class="w-full border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:border-brand-400 focus:bg-white focus:ring-brand-400 @error('message') border-rose-400 @enderror"></textarea>
                @error('message')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">{{ __('site.contact.send') }}</span>
                <span wire:loading wire:target="submit">{{ __('site.contact.sending') }}</span>
            </button>
        </form>
    @endif
</div>
