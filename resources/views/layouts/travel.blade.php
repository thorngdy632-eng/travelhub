<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TravelHub Cambodia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark mb-3" style="background:#0b4f8a;border-bottom:4px solid #17936b">
    <div class="container justify-content-start gap-3">
        <a class="navbar-brand" href="{{ route('dashboard') }}">TravelHub Cambodia</a>
        <a class="text-white" href="{{ route('weather') }}">Weather</a>
        <a class="text-white" href="{{ route('currency') }}">Currency</a>
        <a class="text-white" href="{{ route('fuel.index') }}">Fuel</a>
    </div>
</nav>
<main class="container pb-4">
    @if (session('status')) <div class="alert alert-success">{{ session('status') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
