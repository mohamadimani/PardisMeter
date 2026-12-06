@extends('layouts.app')

@php
    $isFa = $locale === 'fa';
    $isAr = $locale === 'ar';
    $label = fn ($fa, $en, $ar) => $isFa ? $fa : ($isAr ? $ar : $en);
    $isLogin = $mode === 'login';
    $inputClass = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200';
@endphp

@section('content')
    <section class="bg-[#f7f9fc] py-14 sm:py-20">
        <div class="container-site">
            <div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white p-7 shadow-soft sm:p-9">
                <h1 class="text-2xl font-black text-slate-950">
                    {{ $isLogin ? $label('ورود سرمایه‌گذار', 'Investor login', 'دخول المستثمر') : $label('ثبت‌نام سرمایه‌گذار', 'Investor sign-up', 'تسجيل المستثمر') }}
                </h1>
                @if (session('investment_intent'))
                    <p class="mt-3 rounded-xl bg-brand-50 px-4 py-3 text-xs leading-6 text-brand-900">
                        {{ $label('برای ادامه، وارد شوید یا ثبت‌نام کنید. درخواست شما پس از ورود ثبت می‌شود.', 'Log in or sign up to continue. Your request is saved after you sign in.', 'سجّل الدخول أو أنشئ حساباً للمتابعة. سيُسجَّل طلبك بعد الدخول.') }}
                    </p>
                @endif

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs leading-6 text-rose-700">
                        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ $isLogin ? route('investor.login.submit', ['locale' => $locale]) : route('investor.register.submit', ['locale' => $locale]) }}" class="mt-6 space-y-4">
                    @csrf
                    @unless ($isLogin)
                        <div>
                            <label class="text-xs font-bold text-slate-600" for="name">{{ $label('نام و نام خانوادگی', 'Full name', 'الاسم الكامل') }}</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="100" autocomplete="name" class="{{ $inputClass }}">
                        </div>
                    @endunless
                    <div>
                        <label class="text-xs font-bold text-slate-600" for="phone">{{ $label('شماره موبایل', 'Mobile number', 'رقم الجوال') }}</label>
                        <input id="phone" name="phone" type="tel" inputmode="numeric" dir="ltr" value="{{ old('phone') }}" required autocomplete="tel" placeholder="09123456789" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-600" for="password">{{ $label('رمز عبور', 'Password', 'كلمة المرور') }}</label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="{{ $isLogin ? 'current-password' : 'new-password' }}" class="{{ $inputClass }}">
                    </div>
                    @unless ($isLogin)
                        <div>
                            <label class="text-xs font-bold text-slate-600" for="password_confirmation">{{ $label('تکرار رمز عبور', 'Confirm password', 'تأكيد كلمة المرور') }}</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="{{ $inputClass }}">
                        </div>
                    @else
                        <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> {{ $label('مرا به خاطر بسپار', 'Remember me', 'تذكرني') }}</label>
                    @endunless

                    <button type="submit" class="w-full rounded-xl bg-brand-600 px-5 py-3.5 text-sm font-extrabold text-white transition hover:bg-brand-700">
                        {{ $isLogin ? $label('ورود', 'Log in', 'دخول') : $label('ثبت‌نام', 'Sign up', 'تسجيل') }}
                    </button>
                </form>

                <p class="mt-5 text-center text-sm text-slate-500">
                    @if ($isLogin)
                        {{ $label('حساب ندارید؟', 'No account yet?', 'ليس لديك حساب؟') }}
                        <a href="{{ route('investor.register', ['locale' => $locale]) }}" class="font-extrabold text-brand-700 hover:underline">{{ $label('ثبت‌نام', 'Sign up', 'تسجيل') }}</a>
                    @else
                        {{ $label('قبلاً ثبت‌نام کرده‌اید؟', 'Already registered?', 'مسجّل مسبقاً؟') }}
                        <a href="{{ route('investor.login', ['locale' => $locale]) }}" class="font-extrabold text-brand-700 hover:underline">{{ $label('ورود', 'Log in', 'دخول') }}</a>
                    @endif
                </p>
            </div>
        </div>
    </section>
@endsection
