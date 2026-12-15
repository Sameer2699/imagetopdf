@props([
    'tool',
    'field' => 'file',
    'multiple' => false,
    'accept' => '',
    'max' => 20,
    'maxmb' => 20,
    'min' => 1,
    'button' => 'Convert',
    'needs' => null,
])
@php
    $meta = collect(config('tools.items'))->firstWhere('slug', $tool);
    $types = strtoupper(str_replace(',', ', ', $accept));
@endphp

<h1>{{ $meta['icon'] }} {{ $meta['title'] }}</h1>
<p class="sub">{{ $meta['desc'] }}</p>

@if ($needs)
    @include('partials.binary-notice', ['needs' => $needs])
@endif

<form class="card" action="{{ route('tools.'.$tool.'.run') }}" method="POST" enctype="multipart/form-data"
      data-tool-form
      data-field="{{ $field }}"
      data-multiple="{{ $multiple ? 1 : 0 }}"
      data-accept="{{ $accept }}"
      data-max="{{ $max }}"
      data-maxmb="{{ $maxmb }}"
      data-min="{{ $min }}">
    @csrf

    <div class="drop" tabindex="0" role="button">
        <div><strong>Click to choose {{ $multiple ? 'files' : 'a file' }}</strong> or drag &amp; drop {{ $multiple ? 'them' : 'it' }} here</div>
        <small>{{ $types }} · {{ $multiple ? 'up to '.$max.' files · ' : '' }}max {{ $maxmb }} MB each</small>
    </div>
    <input type="file" hidden>

    <ol class="files"></ol>

    <div class="options">{{ $slot }}</div>

    <div class="error" role="alert" hidden></div>

    <button type="submit" class="btn" disabled>{{ $button }}</button>

    <div class="result" hidden></div>

    <p class="note">Your files are processed on the server and deleted straight after.</p>
</form>
