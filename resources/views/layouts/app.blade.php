<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Daily File Tools')</title>
    <link rel="stylesheet" href="{{ asset('css/tools.css') }}">
</head>
<body>
<header class="top">
    <div class="inner">
        <a class="brand" href="{{ route('home') }}">🧰 Daily File Tools</a>
        <nav class="menu" aria-label="Tools">
            @foreach (config('tools.items') as $t)
                <a href="{{ route('tools.'.$t['slug']) }}" @class(['active' => request()->routeIs('tools.'.$t['slug'])])>{{ $t['title'] }}</a>
            @endforeach
        </nav>
    </div>
</header>

<main class="wrap">
    @yield('content')
</main>

<script src="{{ asset('js/tool.js') }}" defer></script>
@stack('scripts')
</body>
</html>
