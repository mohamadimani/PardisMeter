@php
    use App\Support\SiteSettings;

    $items = $record->selected_features ?? [];
    $siteName = SiteSettings::get('site_name', config('app.name'));
    $phone = SiteSettings::get('contact_phone');
    $email = SiteSettings::get('contact_email');
    $address = SiteSettings::get('contact_address');
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>برآورد هزینه — {{ $record->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/vazirmatn.css') }}">
    <style>
        /* Deliberately self-contained: this page is opened in its own tab and
           sent to a printer or saved as PDF, so it must not depend on the panel's
           stylesheet or on any dark-mode class that would print as a black slab. */
        * { box-sizing: border-box; }
        body {
            font-family: Vazirmatn, Tahoma, sans-serif;
            margin: 0;
            padding: 32px;
            color: #1e293b;
            background: #fff;
            font-size: 13px;
            line-height: 1.9;
        }
        .sheet { max-width: 760px; margin: 0 auto; }

        header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        .brand { font-size: 20px; font-weight: 800; }
        .brand small { display: block; font-weight: 400; font-size: 11px; color: #64748b; margin-top: 4px; }
        .meta { text-align: left; font-size: 11px; color: #64748b; }
        .meta strong { color: #1e293b; }

        h2 { font-size: 14px; margin: 24px 0 10px; font-weight: 700; }

        .box { border: 1px solid #e2e8f0; }
        .rows { display: grid; grid-template-columns: 1fr 1fr; }
        .rows div { padding: 9px 12px; border-bottom: 1px solid #f1f5f9; }
        .rows div:nth-child(odd) { border-left: 1px solid #f1f5f9; }
        .rows span { color: #64748b; margin-left: 6px; }

        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 12px; text-align: right; border-bottom: 1px solid #f1f5f9; }
        th { background: #f8fafc; font-size: 11px; color: #475569; font-weight: 700; }
        td.num, th.num { text-align: left; white-space: nowrap; }
        td.idx { width: 34px; text-align: center; color: #94a3b8; font-size: 11px; }
        tr.base td { background: #f8fafc; font-weight: 600; }
        tfoot td {
            border-top: 2px solid #cbd5e1;
            border-bottom: none;
            font-weight: 800;
            font-size: 15px;
            padding-top: 12px;
        }
        .free { color: #059669; }

        .note {
            margin-top: 24px;
            padding: 12px 14px;
            background: #f8fafc;
            border-right: 3px solid #94a3b8;
            font-size: 11px;
            color: #475569;
        }
        footer { margin-top: 32px; padding-top: 12px; border-top: 1px solid #e2e8f0; font-size: 10px; color: #94a3b8; text-align: center; }

        .toolbar { max-width: 760px; margin: 0 auto 20px; display: flex; gap: 8px; }
        .toolbar button {
            font-family: inherit; font-size: 13px; cursor: pointer;
            padding: 8px 18px; border: 1px solid #cbd5e1; background: #fff; color: #1e293b;
        }
        .toolbar button.primary { background: #4f46e5; border-color: #4f46e5; color: #fff; font-weight: 700; }

        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            /* Keep the figures from being split across a page break. */
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <button class="primary" onclick="window.print()">پرینت</button>
    <button onclick="window.close()">بستن</button>
</div>

<div class="sheet">
    <header>
        <div class="brand">
            {{ $siteName }}
            <small>برآورد هزینه‌ی پروژه</small>
        </div>
        <div class="meta">
            <div>شماره درخواست: <strong>{{ $record->id }}</strong></div>
            <div>تاریخ: <strong>{{ \App\Support\LocalizedDate::toJalaliDateTime($record->created_at, 'yyyy/MM/dd') }}</strong></div>
        </div>
    </header>

    <h2>اطلاعات درخواست‌کننده</h2>
    <div class="box rows">
        <div><span>نام:</span>{{ $record->name }}</div>
        <div><span>شماره تماس:</span><span dir="ltr">{{ $record->phone }}</span></div>
        <div><span>نوع سایت:</span>{{ $record->tab_title ?: '—' }}</div>
        <div><span>تاریخ ثبت:</span>{{ \App\Support\LocalizedDate::toJalali($record->created_at) ?? $record->created_at->format('Y/m/d') }}</div>
    </div>

    <h2>امکانات خواسته‌شده</h2>
    <div class="box">
        <table>
            <thead>
                <tr>
                    <th class="idx">#</th>
                    <th>شرح</th>
                    <th class="num">مبلغ (تومان)</th>
                </tr>
            </thead>
            <tbody>
                <tr class="base">
                    <td class="idx">—</td>
                    <td>پکیج پایه{{ $record->tab_title ? ' — ' . $record->tab_title : '' }}</td>
                    <td class="num">{{ number_format((int) $record->base_price) }}</td>
                </tr>

                @forelse ($items as $i => $item)
                    <tr>
                        <td class="idx">{{ $i + 1 }}</td>
                        <td>
                            {{ $item['title'] ?? '—' }}
                            @if (($item['price_type'] ?? null) === 'from')
                                <span style="color:#94a3b8">(شروع از)</span>
                            @endif
                        </td>
                        <td class="num">
                            @if (! empty($item['included']))
                                <span class="free">شامل پکیج پایه</span>
                            @elseif ((int) ($item['price'] ?? 0) === 0)
                                <span class="free">رایگان</span>
                            @else
                                {{ number_format((int) $item['price']) }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="text-align:center;color:#94a3b8;padding:18px">
                            هیچ امکان اضافه‌ای انتخاب نشده بود — فقط پکیج پایه.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td></td>
                    <td>جمع کل</td>
                    <td class="num">{{ number_format((int) $record->total_price) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($record->custom_features)
        <h2>امکانات درخواستی خارج از فهرست</h2>
        <div class="box" style="padding:12px 14px">{{ $record->custom_features }}</div>
    @endif

    @if ($record->message)
        <h2>توضیحات درخواست‌کننده</h2>
        <div class="box" style="padding:12px 14px">{{ $record->message }}</div>
    @endif

    <div class="note">
        این برگه یک برآورد اولیه بر اساس انتخاب‌های خودِ درخواست‌کننده در صفحه‌ی قیمت است و
        پیش‌فاکتور رسمی محسوب نمی‌شود. مبلغ نهایی پس از بررسی دقیق نیازها اعلام می‌شود.
    </div>

    <footer>
        {{ $siteName }}
        @if ($phone) — {{ $phone }} @endif
        @if ($email) — {{ $email }} @endif
        @if ($address) <br>{{ $address }} @endif
    </footer>
</div>

</body>
</html>
