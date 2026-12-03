{{--
    Shown across the top of every panel page while a super admin is logged in
    as a colleague (App\Support\Impersonation). Inline styles: it must look the
    same on every page and not depend on a Tailwind build.
--}}
<div role="status" style="position:sticky;top:0;z-index:50;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.5rem 1rem;padding:.55rem 1rem;background:#f59e0b;color:#1f2937;font-size:.875rem;font-weight:600;text-align:center">
    <span>
        شما با دسترسی «{{ auth()->user()?->name }}» وارد شده‌اید
        @if ($impersonator)
            <span style="font-weight:400">(حساب اصلی: {{ $impersonator->name }})</span>
        @endif
    </span>
    <a href="{{ route('admin.impersonate.leave') }}"
       style="display:inline-flex;align-items:center;gap:.35rem;padding:.3rem .8rem;background:#1f2937;color:#fff;border-radius:.375rem;text-decoration:none">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:1rem;height:1rem" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/>
        </svg>
        بازگشت به پنل مدیریت
    </a>
</div>
