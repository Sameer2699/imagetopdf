@extends('layouts.app')

@section('title', 'Compress PDF')

@section('content')
    <x-tool-form tool="pdf-compress" field="pdf" accept="pdf" :maxmb="100" button="Compress PDF" needs="ghostscript">
        <div class="opt">
            <label for="level">Compression</label>
            <select name="level" id="level">
                <option value="recommended">Recommended (good quality, much smaller)</option>
                <option value="maximum">Maximum (smallest file, lower quality)</option>
                <option value="light">Light (best quality)</option>
                <option value="target">Reduce to a size limit…</option>
            </select>
        </div>

        <div class="opt" data-show-when="level=target">
            <label for="target">Make it smaller than</label>
            <div class="inline">
                <input type="number" name="target" id="target" min="1" step="any" value="500">
                <select name="unit" aria-label="Unit">
                    <option value="KB">KB</option>
                    <option value="MB">MB</option>
                </select>
            </div>
        </div>

        <p class="hint wide" data-show-when="level=target">The best quality that fits under the limit is used. If even the smallest setting cannot reach it, you get the smallest possible file.</p>
    </x-tool-form>
@endsection
