@extends('layouts.app')

@section('title', 'Contact Us')

@section('content')

    @include('partials.page-hero', ['heading' => 'Contact Us'])

    <section class="section">
        <div class="container grid grid-2">

            <div class="card">
                <h2>Get in Touch</h2>
                <p><strong>Address</strong><br>{{ config('school.contact.address') }}</p>
                <p><strong>Phone</strong><br>
                    @foreach (config('school.contact.phones') as $phone)
                        {{ $phone }}<br>
                    @endforeach
                </p>
                <p><strong>Email</strong><br>{{ config('school.contact.email') }}</p>
            </div>

            <div class="card">
                <h2>Send an Enquiry</h2>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <form method="POST" action="{{ route('contact.store') }}" class="form">
                    @csrf

                    <label>
                        Name
                        <input type="text" name="name" value="{{ old('name') }}" required>
                        @error('name') <span class="error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Email
                        <input type="email" name="email" value="{{ old('email') }}" required>
                        @error('email') <span class="error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Phone (optional)
                        <input type="tel" name="phone" value="{{ old('phone') }}">
                        @error('phone') <span class="error">{{ $message }}</span> @enderror
                    </label>

                    <label>
                        Message
                        <textarea name="message" rows="5" required>{{ old('message') }}</textarea>
                        @error('message') <span class="error">{{ $message }}</span> @enderror
                    </label>

                    <button type="submit" class="btn btn-primary">Send</button>
                </form>
            </div>

        </div>
    </section>

@endsection
