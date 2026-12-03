{{--
    Panel brand: the site name, linking out to the public site.

    This is passed to ->brandLogo() as an Htmlable rather than set through
    ->homeUrl(), because the sidebar template renders the home link with
    generate_href_html($homeUrl) and never passes its new-tab argument — so
    homeUrl can only ever open in the same tab. Filament wraps the logo in its
    own <a> only when homeUrl is set, and it is not, so this anchor is not
    nested inside another one.
--}}
<a
    href="{{ url('/') }}"
    target="_blank"
    rel="noopener noreferrer"
    class="fi-brand-link"
    title="دیدن سایت در تب تازه"
>
    <span>{{ filament()->getBrandName() }}</span>

    <svg class="fi-brand-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
        <path
            d="M11.5 3.5h5v5M16 4l-6.5 6.5M14 11.5v4a1.5 1.5 0 0 1-1.5 1.5h-8A1.5 1.5 0 0 1 3 15.5v-8A1.5 1.5 0 0 1 4.5 6h4"
            stroke="currentColor"
            stroke-width="1.6"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    </svg>
</a>
