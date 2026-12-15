@extends('layouts.app')

@section('title', 'Resize image')

@section('content')
    <x-tool-form tool="image-resize" field="images" :multiple="true" accept="jpg,jpeg,png,webp,gif,bmp" :max="30" :maxmb="30" button="Resize images">
        <div class="opt">
            <label for="mode">Resize by</label>
            <select name="mode" id="mode">
                <option value="pixels">Width and height (pixels)</option>
                <option value="percent">Percentage</option>
            </select>
        </div>

        <div class="opt" data-show-when="mode=pixels">
            <label for="preset">Quick size</label>
            <select id="preset">
                <option value="">Custom</option>
                <option value="413x531">Passport photo (413 × 531)</option>
                <option value="600x600">Square (600 × 600)</option>
                <option value="1080x1080">Instagram square (1080 × 1080)</option>
                <option value="1280x720">HD (1280 × 720)</option>
                <option value="1920x1080">Full HD (1920 × 1080)</option>
            </select>
        </div>

        <div class="opt" data-show-when="mode=pixels">
            <label for="width">Width (px)</label>
            <input type="number" name="width" id="width" min="1" max="10000" placeholder="e.g. 800">
        </div>

        <div class="opt" data-show-when="mode=pixels">
            <label for="height">Height (px)</label>
            <input type="number" name="height" id="height" min="1" max="10000" placeholder="e.g. 600">
        </div>

        <div class="opt check" data-show-when="mode=pixels">
            <label><input type="checkbox" name="keep_ratio" value="1" checked> Keep proportions (the picture fits inside this size)</label>
        </div>

        <div class="opt" data-show-when="mode=percent">
            <label for="percent">Scale to (%)</label>
            <input type="number" name="percent" id="percent" min="1" max="400" value="50">
        </div>

        <div class="opt">
            <label for="format">Save as</label>
            <select name="format" id="format">
                <option value="keep">Same format as the original</option>
                <option value="jpg">JPG</option>
                <option value="png">PNG</option>
                <option value="webp">WebP</option>
            </select>
        </div>

        <div class="opt">
            <label for="quality">JPG / WebP quality (1 to 100)</label>
            <input type="number" name="quality" id="quality" min="1" max="100" value="90">
        </div>

        <p class="hint wide">Enter only a width or only a height to change that side and let the other follow automatically. Several files are downloaded together as one ZIP.</p>
    </x-tool-form>
@endsection

@push('scripts')
<script>
    document.getElementById('preset').addEventListener('change', function () {
        if (!this.value) return;
        const [w, h] = this.value.split('x');
        document.getElementById('width').value = w;
        document.getElementById('height').value = h;
    });
</script>
@endpush
