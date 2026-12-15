@extends('layouts.app')

@section('title', 'Change image format')

@section('content')
    <x-tool-form tool="image-convert" field="images" :multiple="true" accept="jpg,jpeg,png,webp,gif,bmp" :max="30" :maxmb="30" button="Convert images">
        <div class="opt">
            <label for="format">Convert to</label>
            <select name="format" id="format">
                <option value="jpg">JPG</option>
                <option value="png">PNG</option>
                <option value="webp">WebP</option>
                <option value="gif">GIF</option>
                <option value="bmp">BMP</option>
            </select>
        </div>

        <div class="opt" data-show-when="format=jpg,webp">
            <label for="quality">Quality (1 to 100)</label>
            <input type="number" name="quality" id="quality" min="1" max="100" value="90">
        </div>

        <p class="hint wide">Transparent areas become white when converting to JPG or BMP. Several files are downloaded together as one ZIP.</p>
    </x-tool-form>
@endsection
