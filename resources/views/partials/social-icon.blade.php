{{--
    Icon for a social platform.

    Two ways to call it:
      @include('partials.social-icon', ['platform' => 'instagram'])
      @include('partials.social-icon', ['platform' => $s->platform, 'socialLink' => $s])

    With a record passed, an admin-uploaded icon wins; otherwise the built-in
    SVG below is used. Callers that only know a platform string (the phone and
    email rows in the footer and contact page) keep working untouched.

    `socialLink` rather than `link`, because @include leaks the parent scope and
    a short name would collide sooner or later.
--}}
@php
    $p = $platform ?? 'website';
    $uploadedIcon = ($socialLink ?? null)?->iconUrl();
@endphp

@if ($uploadedIcon)
    {{-- object-contain: uploads are rarely square, and cropping a logo is worse
         than letter-boxing it. --}}
    <img src="{{ $uploadedIcon }}" alt="{{ ($socialLink ?? null)?->displayLabel() ?? $p }}" loading="lazy" class="h-5 w-5 object-contain">
@else
@switch($p)
    @case('instagram')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M12 2.2c3.2 0 3.6 0 4.9.1 1.2.1 1.8.3 2.2.4.6.2 1 .5 1.4.9.4.4.7.8.9 1.4.2.4.3 1 .4 2.2.1 1.3.1 1.7.1 4.9s0 3.6-.1 4.9c-.1 1.2-.3 1.8-.4 2.2-.2.6-.5 1-.9 1.4-.4.4-.8.7-1.4.9-.4.2-1 .3-2.2.4-1.3.1-1.7.1-4.9.1s-3.6 0-4.9-.1c-1.2-.1-1.8-.3-2.2-.4-.6-.2-1-.5-1.4-.9-.4-.4-.7-.8-.9-1.4-.2-.4-.3-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.9c.1-1.2.3-1.8.4-2.2.2-.6.5-1 .9-1.4.4-.4.8-.7 1.4-.9.4-.2 1-.3 2.2-.4C8.4 2.2 8.8 2.2 12 2.2zm0 1.8c-3.1 0-3.5 0-4.7.1-1.1.1-1.7.2-2.1.4-.5.2-.9.4-1.3.8-.4.4-.6.8-.8 1.3-.2.4-.3 1-.4 2.1C2.6 8.5 2.6 8.9 2.6 12s0 3.5.1 4.7c.1 1.1.2 1.7.4 2.1.2.5.4.9.8 1.3.4.4.8.6 1.3.8.4.2 1 .3 2.1.4 1.2.1 1.6.1 4.7.1s3.5 0 4.7-.1c1.1-.1 1.7-.2 2.1-.4.5-.2.9-.4 1.3-.8.4-.4.6-.8.8-1.3.2-.4.3-1 .4-2.1.1-1.2.1-1.6.1-4.7s0-3.5-.1-4.7c-.1-1.1-.2-1.7-.4-2.1-.2-.5-.4-.9-.8-1.3-.4-.4-.8-.6-1.3-.8-.4-.2-1-.3-2.1-.4-1.2-.1-1.6-.1-4.7-.1zm0 3.1a4.9 4.9 0 110 9.8 4.9 4.9 0 010-9.8zm0 8.1a3.2 3.2 0 100-6.4 3.2 3.2 0 000 6.4zm6.2-8.3a1.15 1.15 0 11-2.3 0 1.15 1.15 0 012.3 0z"/></svg>
        @break
    @case('telegram')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M21.9 4.3l-3.3 15.6c-.2 1.1-.9 1.3-1.8.8l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.4-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.1 13.4l-4.9-1.5c-1.1-.3-1.1-1 .2-1.5l19.2-7.4c.9-.3 1.6.2 1.3 1.3z"/></svg>
        @break
    @case('whatsapp')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.6.1-.2.3-.7 1-.9 1.1-.2.2-.3.2-.6.1-1.8-.9-3-1.6-4.2-3.6-.3-.5.3-.5.8-1.6.1-.2 0-.4 0-.5 0-.1-.6-1.5-.9-2.1-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.7.7-1 1.6-1 2.6 0 1.5 1.1 3 1.3 3.2.2.2 2.2 3.4 5.4 4.7 2.4 1 2.9.8 3.4.8.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15l-1.1 4.1 4.2-1.1A10 10 0 1012 2zm0 18.3c-1.5 0-3-.4-4.3-1.2l-.3-.2-2.5.7.7-2.4-.2-.3A8.3 8.3 0 1112 20.3z"/></svg>
        @break
    @case('linkedin')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M19 3a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h14zM8.3 18.3v-7H6v7h2.3zM7.1 9.9a1.3 1.3 0 100-2.6 1.3 1.3 0 000 2.6zm11.2 8.4v-3.8c0-2-.4-3.6-2.8-3.6-1.1 0-1.9.6-2.2 1.2h-.1V11H11v7.3h2.3v-3.6c0-1 .2-1.9 1.4-1.9s1.2 1.1 1.2 2v3.5h2.4z"/></svg>
        @break
    @case('x')
    @case('twitter')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M18.9 2h3.3l-7.2 8.2L23.6 22h-6.6l-5.2-6.8L6 22H2.7l7.7-8.8L2 2h6.8l4.7 6.2L18.9 2zm-1.2 18h1.8L7.1 3.9H5.2L17.7 20z"/></svg>
        @break
    @case('youtube')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M23 12s0-3.4-.4-5c-.2-.9-.9-1.6-1.8-1.8C19.2 4.8 12 4.8 12 4.8s-7.2 0-8.8.4c-.9.2-1.6.9-1.8 1.8C1 8.6 1 12 1 12s0 3.4.4 5c.2.9.9 1.6 1.8 1.8 1.6.4 8.8.4 8.8.4s7.2 0 8.8-.4c.9-.2 1.6-.9 1.8-1.8.4-1.6.4-5 .4-5zM9.8 15.3V8.7l5.7 3.3-5.7 3.3z"/></svg>
        @break
    @case('aparat')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M12 2a10 10 0 100 20 10 10 0 000-20zm0 3.2a6.8 6.8 0 016.5 4.8 2.4 2.4 0 00-3-1.2 2.4 2.4 0 001.6 4.5A6.8 6.8 0 015.5 12 6.8 6.8 0 0112 5.2zM8.4 7.9a2.4 2.4 0 100 4.8 2.4 2.4 0 000-4.8zm3.6 6a2.4 2.4 0 100 4.8 2.4 2.4 0 000-4.8z"/></svg>
        @break
    @case('facebook')
        <svg viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5"><path d="M22 12a10 10 0 10-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.5h-1.3c-1.2 0-1.6.8-1.6 1.6V12h2.8l-.4 2.9h-2.4v7A10 10 0 0022 12z"/></svg>
        @break
    @case('email')
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
        @break
    @case('phone')
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.3a1 1 0 01.95.68l1 3a1 1 0 01-.25 1L8.5 9.5a11 11 0 006 6l.82-1.5a1 1 0 011-.25l3 1a1 1 0 01.68.95V19a2 2 0 01-2 2A16 16 0 013 5z"/></svg>
        @break
    @default
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M3 12h18M12 3a15 15 0 010 18M12 3a15 15 0 000 18"/></svg>
@endswitch
@endif
