<?php

namespace App\Livewire;

use App\Models\QuoteRequest;
use App\Models\Service;
use App\Support\Bale\BaleMessage;
use App\Support\Bale\BaleNotifier;
use App\Support\Rubika\RubikaMessage;
use App\Support\Rubika\RubikaNotifier;
use Illuminate\Support\Collection;
use Livewire\Component;

class QuoteForm extends Component
{
    public string $name = '';
    public string $company = '';
    public string $phone = '';
    public string $email = '';
    public string $product = '';
    public string $quantity = '';
    public string $unit = '';
    public string $packaging = '';
    public string $message = '';

    /** Honeypot — bots fill it, humans never see it. */
    public string $website = '';

    public bool $sent = false;

    /** Preserve the page locale across Livewire (/livewire/update has no locale prefix). */
    public string $locale = '';

    public function mount(?string $product = null): void
    {
        $this->locale = app()->getLocale();
        $this->product = $product ?? '';
    }

    public function hydrate(): void
    {
        app()->setLocale($this->locale ?: config('app.locale'));
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:5', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'product' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'string', 'max:60'],
            'unit' => ['nullable', 'string', 'in:' . implode(',', array_keys(QuoteRequest::UNITS))],
            'packaging' => ['nullable', 'string', 'in:' . implode(',', array_keys(QuoteRequest::PACKAGING))],
            'message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => __('site.contact.v_name_required'),
            'name.min' => __('site.contact.v_name_min'),
            'phone.required' => __('site.quote.v_phone_required'),
            'email.email' => __('site.contact.v_email'),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('site.contact.name'),
            'company' => __('site.quote.company'),
            'phone' => __('site.contact.phone_field'),
            'email' => __('site.contact.email_field'),
            'product' => __('site.quote.product'),
            'quantity' => __('site.quote.quantity'),
            'message' => __('site.contact.message'),
        ];
    }

    public function submit(): void
    {
        // Silently drop spam bots that filled the honeypot.
        if (filled($this->website)) {
            $this->reset(['name', 'company', 'phone', 'email', 'product', 'quantity', 'unit', 'packaging', 'message', 'website']);
            $this->sent = true;

            return;
        }

        $data = $this->validate();

        $request = QuoteRequest::create([
            ...$data,
            'status' => 'new',
            'locale' => app()->getLocale(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        if (BaleNotifier::enabledFor('quote')) {
            BaleNotifier::sendAfterResponse(BaleMessage::quote($request));
        }

        if (RubikaNotifier::enabledFor('quote')) {
            RubikaNotifier::sendAfterResponse(RubikaMessage::quote($request));
        }

        $this->reset(['name', 'company', 'phone', 'email', 'product', 'quantity', 'unit', 'packaging', 'message']);
        $this->sent = true;

        // The courier panda runs off with the envelope (resources/js/panda-courier.js).
        $this->js('window.pandaCourier?.()');
    }

    /** Active service titles, offered as the product options. */
    protected function productOptions(): Collection
    {
        return Service::query()->active()->translatedIn()->orderBy('sort_order')->get()
            ->map(fn (Service $s) => $s->getTranslation('title', app()->getLocale()))
            ->filter()
            ->values();
    }

    public function render()
    {
        return view('livewire.quote-form', [
            'productOptions' => $this->productOptions(),
            'units' => trans('site.quote.units'),
            'packagingOptions' => trans('site.quote.packaging_options'),
        ]);
    }
}
