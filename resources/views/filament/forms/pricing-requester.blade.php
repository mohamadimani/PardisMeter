@php
    /**
     * Header block for one pricing request — deliberately the same shape as the
     * printed sheet (resources/views/filament/pricing-request-print.blade.php):
     * a bordered box of label/value pairs, two per row.
     *
     * These values are a snapshot and can never be edited, so they are printed
     * as text rather than as disabled inputs, which are full-height boxes that
     * invite a click and do nothing.
     */
    $record = $getRecord();

    $rows = [
        ['نام', $record?->name, null],
        ['شماره تماس', $record?->phone, $record?->phone ? 'tel:' . $record->phone : null],
        ['نوع سایت', $record?->tab_title, null],
        // toJalaliDateTime, not toJalali + format('H:i'): the stored instant is
        // UTC, so the raw clock value was three and a half hours behind Tehran.
        ['تاریخ ثبت', \App\Support\LocalizedDate::toJalaliDateTime($record?->created_at), null],
    ];
@endphp

<div class="space-y-3">
    {{--
        Laid out by .pr-card in public/css/admin-theme.css, not by Tailwind
        utilities: the panel loads Filament's own compiled stylesheet, which does
        not contain this project's app.css classes, so `sm:grid-cols-2` here
        simply did not exist and every pair fell onto its own row.
    --}}
    <div class="pr-card">
        <dl class="pr-grid">
            @foreach ($rows as [$label, $value, $href])
                <div>
                    <dt>{{ $label }}:</dt>
                    <dd>
                        @if (filled($value) && $href)
                            <a href="{{ $href }}" dir="ltr">{{ $value }}</a>
                        @else
                            {{ filled($value) ? $value : '—' }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>

        {{-- Each is drawn only when it has content: an empty labelled box is
             noise on most requests. --}}
        @if (filled($record?->custom_features))
            {{-- Highlighted, because this is a module the catalogue is missing —
                 worth noticing rather than skimming past. --}}
            <div class="pr-note pr-note-warn">
                <span class="pr-note-label">امکاناتی که خواسته و در فهرست نبوده:</span>
                {{ $record->custom_features }}
            </div>
        @endif

        @if (filled($record?->message))
            <div class="pr-note">
                <span class="pr-note-label">توضیحات کاربر:</span>
                {{ $record->message }}
            </div>
        @endif
    </div>

    <div class="pr-meta">
        <span>شماره درخواست: {{ $record?->id }}</span>
        @if ($record?->locale)
            <span>زبان: {{ $record->locale }}</span>
        @endif
        @if ($record?->ip_address)
            <span dir="ltr">IP: {{ $record->ip_address }}</span>
        @endif
    </div>
</div>
