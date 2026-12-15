@extends('layouts.app')

@section('title', 'Image to PDF')

@section('content')
    <x-tool-form tool="image-to-pdf" field="images" :multiple="true" accept="jpg,jpeg,png,webp,gif,bmp" :max="30" :maxmb="20" button="Convert to PDF">
        <div class="opt">
            <label for="page_size">Page size</label>
            <select name="page_size" id="page_size">
                <option value="original">Same as the image (no A4)</option>
                <option value="a4">A4</option>
                <option value="a3">A3</option>
                <option value="a5">A5</option>
                <option value="letter">Letter</option>
                <option value="legal">Legal</option>
            </select>
        </div>

        <div class="opt" data-show-when="page_size=a4,a3,a5,letter,legal">
            <label for="orientation">Page direction</label>
            <select name="orientation" id="orientation">
                <option value="auto">Automatic (follows each image)</option>
                <option value="portrait">Portrait</option>
                <option value="landscape">Landscape</option>
            </select>
        </div>

        <div class="opt">
            <label for="margin">White border</label>
            <select name="margin" id="margin">
                <option value="none">None</option>
                <option value="small">Small</option>
                <option value="normal">Normal</option>
            </select>
        </div>

        <p class="hint wide">Each image becomes one page, in the order shown in the list. With “Same as the image” every page has exactly the size of its picture.</p>
    </x-tool-form>
@endsection
