@extends('layouts.app')

@section('title', 'Daily File Tools')

@section('content')
    <h1>🧰 Daily File Tools</h1>
    <p class="sub">Everyday PDF, document and image jobs in one place. Pick a tool, add your files, download the result.</p>

    @foreach (collect(config('tools.items'))->groupBy('group') as $group => $items)
        <h2 class="group">{{ $group }}</h2>
        <div class="grid">
            @foreach ($items as $t)
                <a class="tile" href="{{ route('tools.'.$t['slug']) }}">
                    <span class="ico">{{ $t['icon'] }}</span>
                    <strong>{{ $t['title'] }}</strong>
                    <span>{{ $t['desc'] }}</span>
                </a>
            @endforeach
        </div>
    @endforeach
@endsection
