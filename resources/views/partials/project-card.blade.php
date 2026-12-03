@php
    use Illuminate\Support\Facades\Storage;
    $locale = app()->getLocale();
    $dir = $direction ?? \App\Support\Locales::direction($locale);
    $img = $project->image ? Storage::disk('public')->url($project->image) : null;
    $alt = $project->getTranslation('image_alt', $locale, false) ?: $project->getTranslation('title', $locale);
    $outcome = $project->getTranslation('outcome', $locale, false);

    /*
     * With no uploaded image every card fell back to the same flat brand
     * rectangle, so a grid of them read as one repeating block. The placeholder
     * now picks a shade from the brand ramp using the project id, which gives
     * the grid some rhythm while staying inside the palette — and it follows
     * the theme, since these are the same CSS variables.
     */
    $placeholderShades = ['600', '700', '500', '800'];
    $placeholderShade = $placeholderShades[$project->id % count($placeholderShades)];
@endphp

<a href="{{ $project->getUrl($locale) }}" class="card group flex flex-col overflow-hidden transition hover:-translate-y-1">
    <div class="relative aspect-[16/10] overflow-hidden" style="background-color: rgb(var(--brand-{{ $placeholderShade }}))">
        @if ($img)
            <img src="{{ $img }}" alt="{{ $alt }}" loading="lazy"
                 class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            {{-- The same drafting grid as the home page hero, so an imageless
                 card still has texture instead of being a flat block. --}}
            <div class="absolute inset-0 opacity-25"
                 style="background-image:linear-gradient(to right, #fff 1px, transparent 1px),linear-gradient(to bottom, #fff 1px, transparent 1px);background-size:28px 28px"></div>
            <div class="relative flex h-full items-center justify-center text-white/90">
                <svg class="h-14 w-14" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </div>
        @endif

        @if ($label = $project->categoryLabel())
            <span class="absolute {{ $dir === 'rtl' ? 'right-3' : 'left-3' }} top-3 bg-white/95 px-3 py-1 text-xs font-bold text-brand-700">
                {{ $label }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-6">
        <h3 class="text-lg font-bold text-slate-900 transition group-hover:text-brand-700">{{ $project->getTranslation('title', $locale) }}</h3>

        @if ($short = $project->getTranslation('short_description', $locale, false))
            <p class="mt-2 line-clamp-2 text-sm leading-7 text-slate-500">{{ $short }}</p>
        @endif

        {{-- What the project changed for its owner, rather than the stack it
             was built with: the visitor is a shop owner, not a developer, and
             "Laravel 13" tells them nothing. The stack stays on the project page. --}}
        @if ($outcome)
            <p class="mt-4 flex items-start gap-2 text-sm font-semibold leading-6 text-slate-700">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>{{ $outcome }}</span>
            </p>
        @endif

        <span class="mt-auto inline-flex pt-5 items-center gap-1 text-sm font-bold text-brand-700">
            {{ __('site.projects.view_project') }}
            <svg class="h-4 w-4 {{ $dir === 'rtl' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </span>
    </div>
</a>
