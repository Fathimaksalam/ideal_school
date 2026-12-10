@extends('layouts.app')

@section('content')

    {{-- Hero --}}
    <section class="hero">
        <div class="container">
            <h1>{{ config('school.name') }}</h1>
            <p class="hero-tagline">{{ config('school.tagline') }}</p>
            <div class="hero-actions">
                <a href="{{ route('admission') }}" class="btn btn-primary">Admissions</a>
                <a href="{{ route('contact') }}" class="btn btn-outline">Contact Us</a>
            </div>
        </div>
    </section>

    {{-- Welcome --}}
    <section class="section">
        <div class="container narrow">
            <h2 class="section-title">Welcome</h2>
            <p>{{ config('school.introduction')[0] }}</p>
            <p>{{ Str::limit(config('school.introduction')[1], 260) }}</p>
            <p class="section-more"><a href="{{ route('about') }}">Read our story &rarr;</a></p>
        </div>
    </section>

    {{-- Principal & Manager --}}
    <section class="section">
        <div class="container">
            <h2 class="section-title">Message from Leadership</h2>
            <div class="grid grid-2">
                @foreach (['principal', 'manager'] as $role)
                    @php $person = config("school.leadership.$role"); @endphp
                    <div class="card">
                        <h3>{{ $person['title'] }}&rsquo;s Desk</h3>
                        <p class="card-excerpt">{{ Str::limit($person['message'], 160) }}</p>
                        <p><strong>{{ $person['name'] }}</strong></p>
                    </div>
                @endforeach
            </div>
            <p class="section-more"><a href="{{ route('leadership') }}">Read full messages &rarr;</a></p>
        </div>
    </section>

    {{-- Mission & Vision --}}
    <section class="section section-alt">
        <div class="container grid grid-2">
            <div class="card">
                <h3>Our Mission</h3>
                <p>{{ config('school.about.mission') }}</p>
            </div>
            <div class="card">
                <h3>Our Vision</h3>
                <p>{{ config('school.about.vision') }}</p>
            </div>
        </div>
    </section>

    {{-- Upcoming events --}}
    <section class="section">
        <div class="container">
            <h2 class="section-title">Upcoming Events &amp; Notices</h2>
            <div class="grid grid-3">
                @foreach ($events as $event)
                    @include('partials.event-card', ['event' => $event])
                @endforeach
            </div>
            <p class="section-more"><a href="{{ route('events') }}">View all events &rarr;</a></p>
        </div>
    </section>

    {{-- Facilities --}}
    <section class="section section-alt">
        <div class="container">
            <h2 class="section-title">Facilities &amp; Features</h2>
            <div class="grid grid-4">
                @foreach ($facilities as $facility)
                    @include('partials.facility-card', ['facility' => $facility])
                @endforeach
            </div>
            <p class="section-more"><a href="{{ route('facilities') }}">See all facilities &rarr;</a></p>
        </div>
    </section>

    {{-- Achievements --}}
    <section class="section">
        <div class="container">
            <h2 class="section-title">Our Achievers</h2>
            <div class="grid grid-4">
                @foreach ($achievements as $student)
                    @include('partials.achievement-card', ['student' => $student])
                @endforeach
            </div>
            <p class="section-more"><a href="{{ route('achievements') }}">View all achievers &rarr;</a></p>
        </div>
    </section>

@endsection
