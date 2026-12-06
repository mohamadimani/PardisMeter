<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\RealEstateProject;
use App\Services\InvestmentOrderService;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvestorAuthController extends Controller
{
    public function showLogin(string $locale)
    {
        return $this->page('login', $locale);
    }

    public function showRegister(string $locale)
    {
        return $this->page('register', $locale);
    }

    public function register(Request $request, string $locale, InvestmentOrderService $orders): RedirectResponse
    {
        $request->merge(['phone' => $this->normalizePhone((string) $request->input('phone'))]);

        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^09\d{9}$/', Rule::unique('investors', 'phone')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => $this->t('نام را وارد کنید.', 'Enter your name.', 'أدخل اسمك.'),
            'phone.required' => $this->t('شماره موبایل را وارد کنید.', 'Enter your mobile number.', 'أدخل رقم الجوال.'),
            'phone.regex' => $this->t('شماره موبایل معتبر نیست.', 'The mobile number is not valid.', 'رقم الجوال غير صالح.'),
            'phone.unique' => $this->t('این شماره قبلاً ثبت شده است. وارد شوید.', 'This number is already registered. Please log in.', 'هذا الرقم مسجل مسبقاً. سجّل الدخول.'),
            'password.min' => $this->t('رمز عبور حداقل ۸ نویسه باشد.', 'The password must be at least 8 characters.', 'يجب ألا تقل كلمة المرور عن 8 أحرف.'),
            'password.confirmed' => $this->t('تکرار رمز عبور یکسان نیست.', 'The password confirmation does not match.', 'تأكيد كلمة المرور غير مطابق.'),
            'password.required' => $this->t('رمز عبور را وارد کنید.', 'Enter a password.', 'أدخل كلمة المرور.'),
        ])->validate();

        $investor = Investor::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'password' => $data['password'],
        ]);

        Auth::guard('investor')->login($investor);
        $request->session()->regenerate();

        return $this->afterLogin($locale, $orders);
    }

    public function login(Request $request, string $locale, InvestmentOrderService $orders): RedirectResponse
    {
        $phone = $this->normalizePhone((string) $request->input('phone'));
        $password = (string) $request->input('password');

        if (! Auth::guard('investor')->attempt(['phone' => $phone, 'password' => $password], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'phone' => $this->t('شماره موبایل یا رمز عبور درست نیست.', 'The mobile number or password is incorrect.', 'رقم الجوال أو كلمة المرور غير صحيحة.'),
            ]);
        }

        $request->session()->regenerate();

        return $this->afterLogin($locale, $orders);
    }

    public function logout(Request $request, string $locale): RedirectResponse
    {
        Auth::guard('investor')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('home', ['locale' => $locale]);
    }

    /** If the visitor pressed "Continue" before logging in, finish that order now. */
    private function afterLogin(string $locale, InvestmentOrderService $orders): RedirectResponse
    {
        $intent = session()->pull('investment_intent');

        if (! $intent) {
            return redirect()->route('investor.panel', ['locale' => $locale]);
        }

        $project = RealEstateProject::query()->published()->find($intent['project_id']);

        if (! $project) {
            return redirect()->route('investor.panel', ['locale' => $locale]);
        }

        try {
            $quote = $orders->quote($project, $intent['unit_id'] ?: null, $intent['mode'], (string) $intent['value']);
        } catch (ValidationException $e) {
            return redirect()->to($project->getUrl($locale))->withErrors($e->errors());
        }

        $investment = $orders->createPending(Auth::guard('investor')->user(), $project, $quote);

        return redirect()->route('investor.investments.show', ['locale' => $locale, 'code' => $investment->code])->with('investment_created', true);
    }

    private function page(string $mode, string $locale)
    {
        $seo = Seo::make()
            ->title($mode === 'login'
                ? $this->t('ورود سرمایه‌گذار | پردیس متر', 'Investor login | Pardis Meter', 'دخول المستثمر | پردیس متر')
                : $this->t('ثبت‌نام سرمایه‌گذار | پردیس متر', 'Investor sign-up | Pardis Meter', 'تسجيل المستثمر | پردیس متر'))
            ->noindex(true);

        return view('pages.investor.auth', compact('mode', 'locale', 'seo'));
    }

    /** 09xxxxxxxxx from Persian/Arabic digits, +98, 0098 and 9xxxxxxxxx. */
    private function normalizePhone(string $phone): string
    {
        $phone = strtr($phone, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $phone = preg_replace('/\D/', '', $phone) ?? '';

        if (str_starts_with($phone, '0098')) {
            $phone = '0' . substr($phone, 4);
        } elseif (str_starts_with($phone, '98') && strlen($phone) === 12) {
            $phone = '0' . substr($phone, 2);
        } elseif (strlen($phone) === 10 && str_starts_with($phone, '9')) {
            $phone = '0' . $phone;
        }

        return $phone;
    }

    private function t(string $fa, string $en, string $ar): string
    {
        return match (app()->getLocale()) {
            'fa' => $fa,
            'ar' => $ar,
            default => $en,
        };
    }
}
