@extends('layouts.app')

@section('title', 'Admission')

@section('content')

    @include('partials.page-hero', ['heading' => 'Admission'])

    <section class="section">
        <div class="container narrow">
            <h2>Admission Open</h2>
            <p>{{ config('school.about.admission') }}</p>

            <h2>How to Apply</h2>
            <ol class="steps">
                @foreach (config('school.admission_steps') as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>

            <p class="section-more">
                <a href="{{ route('contact') }}" class="btn btn-primary">Enquire Now</a>
            </p>
        </div>
    </section>

@endsection
