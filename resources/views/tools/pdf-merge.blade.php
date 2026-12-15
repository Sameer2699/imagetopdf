@extends('layouts.app')

@section('title', 'Merge PDF')

@section('content')
    <x-tool-form tool="pdf-merge" field="pdfs" :multiple="true" accept="pdf" :max="30" :maxmb="50" :min="2" button="Merge PDFs" needs="ghostscript?">
        <p class="hint wide">Add at least two PDFs. They are joined in the order shown in the list; use the arrows to change the order.</p>
    </x-tool-form>
@endsection
