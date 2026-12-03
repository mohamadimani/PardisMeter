{{--
    Back-to-top: a panda on a bamboo stalk (resources/js/panda-climber.js).
    The panda's height on the stalk follows the scroll position, so it climbs up
    as the page scrolls back. Sits at the top of the floating contact column
    (partials/floating-contact), and only appears once the visitor is a screen
    or so down the page.
--}}
<button type="button" data-panda-climber
        class="panda-climber relative h-32 w-12"
        aria-label="{{ __('site.fun.to_top') }}" title="{{ __('site.fun.to_top') }}">
    <span class="panda-climber-stalk absolute inset-y-0 left-1/2 w-2.5 -translate-x-1/2"></span>
    <svg class="absolute -top-2 left-1/2 h-4 w-7" viewBox="0 0 40 20" aria-hidden="true">
        <path d="M20 18C14 8 6 4 0 4 6 10 12 16 20 18Z" fill="#65a30d"/>
        <path d="M20 18C26 8 34 4 40 4 34 10 28 16 20 18Z" fill="#84cc16"/>
    </svg>
    <svg class="panda-climber-panda absolute left-1/2 h-11 w-11 -translate-x-1/2" viewBox="0 0 100 100" aria-hidden="true">
        <ellipse cx="50" cy="80" rx="22" ry="17" fill="#fff" stroke="#1e293b" stroke-width="4"/>
        <ellipse class="climber-foot-a" cx="31" cy="93" rx="9" ry="7" fill="#1e293b"/>
        <ellipse class="climber-foot-b" cx="69" cy="93" rx="9" ry="7" fill="#1e293b"/>
        <circle cx="28" cy="20" r="11" fill="#1e293b"/>
        <circle cx="72" cy="20" r="11" fill="#1e293b"/>
        <circle cx="50" cy="44" r="29" fill="#fff" stroke="#1e293b" stroke-width="4"/>
        <ellipse cx="38" cy="42" rx="8" ry="11" fill="#1e293b" transform="rotate(25 38 42)"/>
        <ellipse cx="62" cy="42" rx="8" ry="11" fill="#1e293b" transform="rotate(-25 62 42)"/>
        <circle cx="39" cy="41" r="3.5" fill="#fff"/>
        <circle cx="61" cy="41" r="3.5" fill="#fff"/>
        <ellipse cx="50" cy="55" rx="5" ry="3.5" fill="#1e293b"/>
        <ellipse class="climber-paw-a" cx="17" cy="64" rx="9" ry="7" fill="#1e293b"/>
        <ellipse class="climber-paw-b" cx="83" cy="64" rx="9" ry="7" fill="#1e293b"/>
    </svg>
</button>
