@extends('layouts.app')

@section('title', 'JPG file size')

@section('content')
    <x-tool-form tool="image-size" field="images" :multiple="true" accept="jpg,jpeg,png,webp,gif,bmp" :max="30" :maxmb="30" button="Change file size">
        <div class="opt">
            <label for="mode">I want to</label>
            <select name="mode" id="mode">
                <option value="decrease">Reduce the size (smaller than…)</option>
                <option value="increase">Increase the size (at least…)</option>
            </select>
        </div>

        <div class="opt">
            <label for="target">Size</label>
            <div class="inline">
                <input type="number" name="target" id="target" min="1" step="any" value="100">
                <select name="unit" aria-label="Unit">
                    <option value="KB">KB</option>
                    <option value="MB">MB</option>
                </select>
            </div>
        </div>

        <p class="hint wide" data-show-when="mode=decrease">The result is a JPG no bigger than this size. The quality is lowered first; if that is not enough, the picture is also made smaller in pixels. Use “Resize image” if you need exact pixel dimensions.</p>
        <p class="hint wide" data-show-when="mode=increase">For websites that ask for a minimum size. The file is enlarged by adding invisible padding data, so the picture and its quality stay exactly the same.</p>
        <p class="hint wide">The result is always a JPG. PNG, WebP, GIF and BMP files are converted.</p>
    </x-tool-form>
@endsection
