<?php

namespace App\Livewire;

use App\Models\ContactMessage;
use App\Support\Bale\BaleMessage;
use App\Support\Bale\BaleNotifier;
use App\Support\Rubika\RubikaMessage;
use App\Support\Rubika\RubikaNotifier;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ContactForm extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $subject = '';
    public string $message = '';

    /** Honeypot — bots fill it, humans never see it. */
    public string $website = '';

    public bool $sent = false;

    /** Preserve the page locale across Livewire (/livewire/update has no locale prefix). */
    public string $locale = '';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    public function hydrate(): void
    {
        app()->setLocale($this->locale ?: config('app.locale'));
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => __('site.contact.v_name_required'),
            'name.min' => __('site.contact.v_name_min'),
            'email.email' => __('site.contact.v_email'),
            'message.required' => __('site.contact.v_message_required'),
            'message.min' => __('site.contact.v_message_min'),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => __('site.contact.name'),
            'email' => __('site.contact.email_field'),
            'phone' => __('site.contact.phone_field'),
            'subject' => __('site.contact.subject'),
            'message' => __('site.contact.message'),
        ];
    }

    public function submit(): void
    {
        // Silently drop spam bots that filled the honeypot.
        if (filled($this->website)) {
            $this->reset(['name', 'email', 'phone', 'subject', 'message', 'website']);
            $this->sent = true;

            return;
        }

        $data = $this->validate();

        $message = ContactMessage::create([
            ...$data,
            'locale' => app()->getLocale(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        // After the record is safely stored, never before: the notification is
        // a convenience, the row is the thing that must not be lost.
        if (BaleNotifier::enabledFor('contact')) {
            BaleNotifier::sendAfterResponse(BaleMessage::contact($message));
        }

        if (RubikaNotifier::enabledFor('contact')) {
            RubikaNotifier::sendAfterResponse(RubikaMessage::contact($message));
        }

        $this->reset(['name', 'email', 'phone', 'subject', 'message']);
        $this->sent = true;

        // The courier panda runs off with the envelope (resources/js/panda-courier.js).
        $this->js('window.pandaCourier?.()');
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
