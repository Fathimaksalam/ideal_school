<article class="card event-card">
    <div class="event-date">{{ \Carbon\Carbon::parse($event['date'])->format('d M Y') }}</div>
    <h3>{{ $event['title'] }}</h3>
    <p>{{ $event['description'] }}</p>
</article>
