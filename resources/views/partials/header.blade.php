@php
    $navItems = [
        'home' => 'Home',
        'about' => 'About Us',
        'leadership' => 'Leadership',
        'admission' => 'Admission',
        'facilities' => 'Facilities',
        'achievements' => 'Achievements',
        'events' => 'Events',
        'contact' => 'Contact',
    ];
@endphp

@if (config('school.announcement'))
    <div class="announcement">
        <div class="announcement-text">{{ config('school.announcement') }}</div>
    </div>
@endif

<header class="site-header">
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset(config('school.logo')) }}" alt="{{ config('school.name') }} logo" class="brand-logo">
            <span class="brand-name">{{ config('school.name') }}</span>
        </a>

        {{-- Mobile menu uses <details> so it works without JavaScript --}}
        <details class="mobile-menu">
            <summary aria-label="Open menu">Menu</summary>
            <nav class="main-nav" aria-label="Main navigation">
                @foreach ($navItems as $name => $label)
                    <a href="{{ route($name) }}" class="{{ request()->routeIs($name) ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </details>
    </div>
</header>
