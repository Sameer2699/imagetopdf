@extends('layouts.app')

@section('title', 'PDF to Word')

@section('content')
    <x-tool-form tool="pdf-to-docx" field="file" accept="pdf" :maxmb="50" button="Convert to Word" needs="libreoffice">
        <p class="hint wide">Works best on PDFs made from Word or other text documents. Complex layouts, tables and scanned pages (pictures of text) will not convert perfectly, and scanned PDFs cannot be turned into editable text without OCR.</p>
    </x-tool-form>
@endsection
