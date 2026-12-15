@extends('layouts.app')

@section('title', 'Word to PDF')

@section('content')
    <x-tool-form tool="docx-to-pdf" field="file" accept="docx,doc,odt,rtf,txt,xlsx,xls,pptx,ppt,ods,odp" :maxmb="50" button="Convert to PDF" needs="libreoffice">
        <p class="hint wide">The first conversion can take 10 to 30 seconds while LibreOffice starts. Fonts that are not installed on the server are replaced, so the layout can differ slightly from Word.</p>
    </x-tool-form>
@endsection
