{{-- App\Filament\Widgets\QuickLinks — styles in public/css/work-manager.css (.wm-quick). --}}
<x-filament-widgets::widget>
    <div class="wm-quick">
        @foreach ($links as $link)
            <a href="{{ $link['url'] }}" class="wm-quick-item wm-tone-{{ $link['tone'] }}">
                <span class="wm-stat-icon"><x-dynamic-component :component="$link['icon']" /></span>
                <span class="wm-quick-label">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </div>
</x-filament-widgets::widget>
