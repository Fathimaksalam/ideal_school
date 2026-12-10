@extends('layouts.app')

@section('title', 'Achievements')

@section('content')

    @include('partials.page-hero', ['heading' => 'Our Achievers'])

    <section class="section">
        <div class="container">
            <div class="grid grid-4">
                @foreach (config('school.achievements') as $student)
                    @include('partials.achievement-card', ['student' => $student])
                @endforeach
            </div>
        </div>
    </section>

@endsection
