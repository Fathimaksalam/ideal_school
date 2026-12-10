@extends('layouts.app')

@section('title', 'Leadership')

@section('content')

    @include('partials.page-hero', ['heading' => 'Leadership'])

    <section class="section">
        <div class="container">
            @foreach (['principal', 'manager'] as $role)
                @php $person = config("school.leadership.$role"); @endphp
                <div class="leader">
                    <div class="leader-photo">
                        @if ($person['photo'])
                            <img src="{{ asset($person['photo']) }}" alt="{{ $person['name'] }}">
                        @else
                            <span>{{ Str::substr($person['name'], 0, 1) }}</span>
                        @endif
                    </div>
                    <div class="leader-body">
                        <h2>{{ $person['title'] }}&rsquo;s Desk</h2>
                        <p class="leader-name">{{ $person['name'] }}, {{ $person['title'] }}</p>
                        <p>{{ $person['message'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

@endsection
