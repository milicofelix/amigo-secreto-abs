@props(['title'])

<div {{ $attributes->class('as-celebration-hero') }}>
    <div>
        <h1>{{ $title }}</h1>
        <p>{{ $slot }}</p>
    </div>
    <img src="{{ asset('images/participant-gifts.webp') }}" alt="" width="640" height="427" fetchpriority="high">
</div>
