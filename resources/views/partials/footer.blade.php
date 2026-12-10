<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h3>{{ config('school.name') }}</h3>
            <p>{{ config('school.motto') }}</p>
        </div>

        <div>
            <h3>Contact</h3>
            <p>{{ config('school.contact.address') }}</p>
            <p>
                @foreach (config('school.contact.phones') as $phone)
                    <a href="tel:{{ str_replace(' ', '', $phone) }}">{{ $phone }}</a><br>
                @endforeach
            </p>
            <p><a href="mailto:{{ config('school.contact.email') }}">{{ config('school.contact.email') }}</a></p>
        </div>

        <div>
            <h3>Quick Links</h3>
            <p><a href="{{ route('about') }}">About Us</a></p>
            <p><a href="{{ route('admission') }}">Admission</a></p>
            <p><a href="{{ route('events') }}">Events &amp; Notices</a></p>
            <p><a href="{{ route('contact') }}">Contact Us</a></p>
        </div>
    </div>

    <div class="footer-bottom">
        &copy; {{ date('Y') }} {{ config('school.name') }}. All rights reserved.
    </div>
</footer>
