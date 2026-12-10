@extends('layouts.app')

@section('title', 'About Us')

@section('content')

    @include('partials.page-hero', ['heading' => 'About Us'])

    <section class="section">
        <div class="container narrow">
            <h2>Welcome</h2>
            @foreach (config('school.introduction') as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach

            <h2>About Us</h2>
            <p>{{ config('school.about.about_us') }}</p>

            <h2>Our Motto</h2>
            <p>&ldquo;{{ config('school.motto') }}&rdquo;</p>

            <h2>Inspiration</h2>
            <p>{{ config('school.about.inspiration') }}</p>

            <h2>Admission Policy</h2>
            <p>{{ config('school.about.admission') }}</p>

            <div class="grid grid-2">
                <div class="card">
                    <h3>Mission</h3>
                    <p>{{ config('school.about.mission') }}</p>
                </div>
                <div class="card">
                    <h3>Vision</h3>
                    <p>{{ config('school.about.vision') }}</p>
                </div>
            </div>
        </div>
    </section>

@endsection
