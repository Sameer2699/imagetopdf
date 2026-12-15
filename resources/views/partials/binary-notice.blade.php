@php
    // "ghostscript?" means the program is optional for this tool.
    $optional = str_ends_with($needs, '?');
    $programs = [
        'ghostscript' => [
            'name' => 'Ghostscript',
            'found' => \App\Support\Binaries::ghostscript(),
            'url' => 'https://ghostscript.com/releases/gsdnld.html',
            'env' => 'GHOSTSCRIPT_PATH',
        ],
        'libreoffice' => [
            'name' => 'LibreOffice',
            'found' => \App\Support\Binaries::libreoffice(),
            'url' => 'https://www.libreoffice.org/download/download-libreoffice/',
            'env' => 'LIBREOFFICE_PATH',
        ],
    ];
    $p = $programs[rtrim($needs, '?')];
@endphp

@unless ($p['found'])
    <div class="notice {{ $optional ? 'info' : 'warn' }}">
        <strong>{{ $optional ? 'Optional: ' : 'Needs ' }}{{ $p['name'] }}</strong>
        @if ($optional)
            <span>Most PDFs merge without it, but some newer PDFs need the free {{ $p['name'] }} program.</span>
        @else
            <span>This tool uses the free {{ $p['name'] }} program, which was not found on this computer.</span>
        @endif
        <span>Download and install it from <a href="{{ $p['url'] }}" target="_blank" rel="noopener">{{ parse_url($p['url'], PHP_URL_HOST) }}</a>
        with the default options, then reload this page. If it is installed somewhere unusual, set <code>{{ $p['env'] }}</code> in your <code>.env</code> file.</span>
    </div>
@endunless
