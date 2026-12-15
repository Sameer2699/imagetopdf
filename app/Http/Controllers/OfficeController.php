<?php

namespace App\Http\Controllers;

use App\Support\Binaries;
use App\Support\Download;
use App\Support\ToolException;
use App\Support\Workspace;
use Illuminate\Http\Request;

/** Word/Office <-> PDF, done by the free LibreOffice running in the background. */
class OfficeController extends Controller
{
    public function wordToPdf(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:docx,doc,odt,rtf,txt,xlsx,xls,pptx,ppt,ods,odp', 'max:51200'],
        ]);

        return ToolException::guard(function () use ($request) {
            return $this->convert($request, 'pdf', ['--convert-to', 'pdf']);
        });
    }

    public function pdfToWord(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:pdf', 'max:51200'],
        ]);

        return ToolException::guard(function () use ($request) {
            return $this->convert($request, 'docx', [
                '--infilter=writer_pdf_import', // open the PDF as an editable text document
                '--convert-to', 'docx:MS Word 2007 XML',
            ]);
        });
    }

    /** @param  list<string>  $convertArgs */
    private function convert(Request $request, string $outputExt, array $convertArgs)
    {
        $office = Binaries::libreoffice() ?? throw new ToolException('This tool needs the free LibreOffice program. See the note at the top of this page for how to install it.');

        $upload = $request->file('file');
        $name = Workspace::cleanName($upload, 'document');
        $original = $upload->getSize();

        $ws = Workspace::make();
        $in = $ws->store($upload, 'input');
        $outDir = $ws->makeDir('out');

        // A private LibreOffice profile per request avoids "already running" lock problems.
        $profile = 'file:///'.ltrim(str_replace([' ', '\\'], ['%20', '/'], $ws->path('profile')), '/');

        $process = Binaries::run([
            $office,
            '-env:UserInstallation='.$profile,
            '--headless', '--norestore', '--nolockcheck',
            ...$convertArgs,
            '--outdir', $outDir,
            $in,
        ], 240);

        $result = $outDir.DIRECTORY_SEPARATOR.'input.'.$outputExt;

        if (! is_file($result)) {
            throw new ToolException('The file could not be converted. It may be damaged or password-protected.'.Binaries::errorText($process));
        }

        return Download::file($result, $name.'.'.$outputExt, $original);
    }
}
