<article class="card achiever">
    <div class="achiever-photo">
        @if ($student['photo'])
            <img src="{{ asset($student['photo']) }}" alt="{{ $student['name'] }}">
        @else
            <span>{{ Str::substr($student['name'], 0, 1) }}</span>
        @endif
    </div>
    <h3>{{ $student['name'] }}</h3>
    <p class="achiever-score">{{ $student['score'] }}</p>
</article>
