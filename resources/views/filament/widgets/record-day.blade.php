{{--
    Record-day celebration (App\Filament\Widgets\RecordDay). The confetti runs
    once per browser per record day, so refreshing the dashboard does not keep
    setting it off.
--}}
<x-filament-widgets::widget>
    <x-filament::section>
        <div style="display:flex;align-items:center;gap:1rem"
             x-data
             x-init="if (localStorage.getItem('record-day-confetti') !== @js($date)) {
                 localStorage.setItem('record-day-confetti', @js($date));
                 setTimeout(() => window.bambooConfetti?.(), 400);
             }">
            {{-- A panda in a party hat --}}
            <svg viewBox="0 0 200 210" style="width:4.5rem;height:4.5rem;flex-shrink:0" aria-hidden="true">
                <circle cx="46" cy="62" r="25" fill="#1e293b"/>
                <circle cx="154" cy="62" r="25" fill="#1e293b"/>
                <ellipse cx="100" cy="122" rx="80" ry="72" fill="#fff" stroke="#1e293b" stroke-width="5"/>
                <ellipse cx="68" cy="114" rx="19" ry="26" fill="#1e293b" transform="rotate(28 68 114)"/>
                <ellipse cx="132" cy="114" rx="19" ry="26" fill="#1e293b" transform="rotate(-28 132 114)"/>
                <g fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round">
                    <path d="M61 116 Q70 105 79 116"/><path d="M121 116 Q130 105 139 116"/>
                </g>
                <ellipse cx="50" cy="146" rx="11" ry="6.5" fill="#fda4af" opacity=".6"/>
                <ellipse cx="150" cy="146" rx="11" ry="6.5" fill="#fda4af" opacity=".6"/>
                <ellipse cx="100" cy="141" rx="10" ry="7" fill="#1e293b"/>
                <path d="M84 152 Q100 176 116 152 Z" fill="#7f1d1d" stroke="#1e293b" stroke-width="4" stroke-linejoin="round"/>
                {{-- Hat --}}
                <path d="M78 54 L104 2 L128 52 Z" fill="#f59e0b" stroke="#1e293b" stroke-width="4" stroke-linejoin="round"/>
                <path d="M90 30 L116 26 M84 44 L122 40" stroke="#ef4444" stroke-width="6"/>
                <circle cx="104" cy="4" r="8" fill="#ec4899"/>
            </svg>

            <div>
                <p style="font-size:1.25rem;font-weight:800">🏆 رکورد جدید!</p>
                <p style="margin-top:.25rem;font-size:.875rem;opacity:.75">
                    امروز تا این لحظه {{ $today }} بازدید واقعی ثبت شده؛ بیشترین روز قبلی {{ $best }} بازدید بود. 🐼🎉
                </p>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
