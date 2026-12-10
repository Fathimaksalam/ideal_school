@extends('layouts.app')

@section('title', 'Events & Notices')

@section('content')

    @include('partials.page-hero', ['heading' => 'Events & Notices'])

    <section class="section">
        <div class="container">
            <div class="grid grid-3">
                @foreach (config('school.events') as $event)
                    @include('partials.event-card', ['event' => $event])
                @endforeach
            </div>
        </div>
    </section>

@endsection
