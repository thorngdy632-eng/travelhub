<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TravelHub Cambodia</title>
    @vite(['resources/js/app.js'])
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar px-3 mb-3" style="background:#0b4f8a">
    <a class="navbar-brand text-white" href="{{ route('dashboard') }}">TravelHub Cambodia</a>
    <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn btn-sm btn-light">Log out</button></form>
</nav>
<main class="container">@yield('content')</main>
</body>
</html>
