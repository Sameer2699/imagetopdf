<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: {{ $margin }}px; }
        body { margin: 0; padding: 0; }
        .page { width: {{ $boxW }}px; height: {{ $boxH }}px; text-align: center; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        img { display: block; margin: 0 auto; }
    </style>
</head>
<body>
@foreach ($items as $item)
    <div class="page">
        <img src="{{ $item['src'] }}" width="{{ $item['width'] }}" height="{{ $item['height'] }}">
    </div>
@endforeach
</body>
</html>
