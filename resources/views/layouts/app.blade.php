<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('school.name')) | {{ config('school.short_name') }}</title>
    <meta name="description" content="@yield('description', config('school.tagline'))">
    <link rel="icon" href="{{ asset(config('school.logo')) }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>
<body>

    @include('partials.header')

    <main>
        @yield('content')
    </main>

    @include('partials.footer')

</body>
</html>
