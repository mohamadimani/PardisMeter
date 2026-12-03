{{--
    The fields an activity changed, old value beside new (ActivityLogResource).
    Inline styles: the panel ships only Filament's compiled CSS, so utility
    classes that Filament itself never uses would not reach the page.
--}}
@php
    $labels = \App\Filament\Resources\ActivityLogResource::FIELD_LABELS;
    $show = fn ($value) => match (true) {
        $value === null || $value === '' => '—',
        $value === '1' => 'بله',
        $value === '0' => 'خیر',
        default => $value,
    };
@endphp

<table style="width:100%;border-collapse:collapse;font-size:.875rem">
    <thead>
        <tr style="text-align:start;border-bottom:1px solid rgba(128,128,128,.25)">
            <th style="padding:.5rem;text-align:start;width:18%">فیلد</th>
            <th style="padding:.5rem;text-align:start;width:41%">قبل</th>
            <th style="padding:.5rem;text-align:start;width:41%">بعد</th>
        </tr>
    </thead>
    <tbody>
        @foreach ((array) $getState() as $field => [$old, $new])
            <tr style="border-bottom:1px solid rgba(128,128,128,.15);vertical-align:top">
                <td style="padding:.5rem;font-weight:600">{{ $labels[$field] ?? $field }}</td>
                <td style="padding:.5rem;opacity:.7;word-break:break-word" dir="auto">{{ $show($old) }}</td>
                <td style="padding:.5rem;word-break:break-word" dir="auto">{{ $show($new) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
