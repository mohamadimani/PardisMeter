{{--
    Section header: number, rule, title, subtitle.

    Once the shadows and rounded corners were removed, nothing marked where one
    section ended and the next began — the page read as three long blocks. This
    is the replacement: a numbered eyebrow with a short brand rule, repeated at
    the top of every section, so each one announces itself.

    Aligned to the start (right in RTL) rather than centred, matching the
    asymmetric hero. Pass align="center" for the rare block that needs it.

    Usage:
      @include('partials.section-head', [
          'title'  => __('site.home.services_heading'),
          'sub'    => __('site.home.services_sub'),
      ])
--}}
@php
    $headAlign = $align ?? 'start';
    $headSub = $sub ?? null;
@endphp

<div class="{{ $headAlign === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-2xl' }}">
    {{--
        No eyebrow: the numbers and the brand rule were both tried and both
        read as clutter. Separation now comes only from the alternating
        surfaces and the rule at each section boundary.
    --}}
    <h2 class="section-title">{{ $title }}</h2>

    @if ($headSub)
        <p class="mt-3 leading-8 text-slate-500">{{ $headSub }}</p>
    @endif
</div>
