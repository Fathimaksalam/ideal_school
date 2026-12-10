@extends('layouts.app')

@section('title', 'Facilities')

@section('content')

    @include('partials.page-hero', ['heading' => 'Facilities & Features'])

    <section class="section">
        <div class="container">
            <div class="grid grid-3">
                @foreach (config('school.facilities') as $facility)
                    @include('partials.facility-card', ['facility' => $facility])
                @endforeach
            </div>
        </div>
    </section>

@endsection
