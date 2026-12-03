<?php

namespace App\Filament\Pages\Auth;

use App\Support\IranianMobile;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    /** Use Filament's normal login flow, replacing only the email field. */
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        TextInput::make('phone')
                            ->label('شماره موبایل')
                            ->placeholder('09123456789')
                            ->tel()
                            ->required()
                            ->autocomplete()
                            ->autofocus()
                            ->extraInputAttributes(['tabindex' => 1]),
                        $this->getPasswordFormComponent()
                            ->label('رمز عبور')
                            ->extraInputAttributes(['tabindex' => 2]),
                        $this->getRememberFormComponent(),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'phone' => IranianMobile::normalize((string) ($data['phone'] ?? '')),
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.phone' => __('filament-panels::pages/auth/login.messages.failed'),
        ]);
    }

    public function getTitle(): string | Htmlable
    {
        return 'ورود به پنل مدیریت';
    }

    public function getHeading(): string | Htmlable
    {
        return 'ورود به پنل مدیریت';
    }
}
