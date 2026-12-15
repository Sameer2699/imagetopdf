<?php

namespace App\Http\Controllers;

use App\Support\Binaries;
use App\Support\Download;
use App\Support\ToolException;
use App\Support\Workspace;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use setasign\Fpdi\Fpdi;

class PdfController extends Controller
{
    /** Join PDFs in the order they were uploaded. */
    public function merge(Request $request)
    {
        $request->validate([
            'pdfs' => ['required', 'array', 'min:2', 'max:30'],
            'pdfs.*' => ['required', 'file', 'extensions:pdf', 'max:51200'],
        ]);

        return ToolException::guard(function () use ($request) {
            $ws = Workspace::make();
            $paths = [];
            $original = 0;

            foreach ($request->file('pdfs') as $i => $upload) {
                $original += $upload->getSize();
                $name = $upload->getClientOriginalName();
                $paths[] = $path = $ws->store($upload, "in$i");
                $this->assertPdf($path, $name);
            }

            $out = $ws->path('merged.pdf');

            try {
                $this->mergeWithFpdi($paths, $out);
            } catch (\Throwable) {
                // Many modern PDFs use a compressed format the built-in merger cannot read;
                // Ghostscript can read all of them.
                $gs = Binaries::ghostscript();
                if (! $gs) {
                    throw new ToolException('One of these PDFs uses a newer PDF format that the built-in merger cannot read. Install the free Ghostscript program (see the note at the top of this page) and try again.');
                }

                $this->mergeWithGhostscript($gs, $paths, $out);
            }

            return Download::file($out, 'merged-'.now()->format('Ymd-His').'.pdf', $original);
        });
    }

    /** Make a PDF smaller, optionally down to a target size. */
    public function compress(Request $request)
    {
        $data = $request->validate([
            'pdf' => ['required', 'file', 'extensions:pdf', 'max:102400'],
            'level' => ['required', Rule::in(['light', 'recommended', 'maximum', 'target'])],
            'target' => ['nullable', 'required_if:level,target', 'numeric', 'min:1', 'max:102400'],
            'unit' => ['nullable', Rule::in(['KB', 'MB'])],
        ]);

        return ToolException::guard(function () use ($request, $data) {
            $gs = Binaries::ghostscript() ?? throw new ToolException('Compressing PDFs needs the free Ghostscript program. See the note at the top of this page for how to install it.');

            $ws = Workspace::make();
            $upload = $request->file('pdf');
            $name = Workspace::cleanName($upload, 'document');
            $original = $upload->getSize();
            $in = $ws->store($upload, 'input');
            $this->assertPdf($in, $upload->getClientOriginalName());

            $limit = 0;
            if ($data['level'] === 'target') {
                // 1 KB = 1000 bytes here, so the result is under the limit however a website counts.
                $limit = (int) floor($data['target'] * (($data['unit'] ?? 'KB') === 'MB' ? 1_000_000 : 1000));
            }

            $steps = match ($data['level']) {
                'light' => ['printer'],
                'recommended' => ['ebook'],
                'maximum' => ['screen'],
                'target' => ['printer', 'ebook', 'screen', 'extreme'], // best quality that fits wins
            };

            $chosen = null;
            $smallest = null;
            foreach ($steps as $step) {
                $out = $ws->path("out-$step.pdf");
                $this->ghostscript($gs, $in, $out, $step);
                $candidate = ['path' => $out, 'size' => filesize($out)];

                if ($smallest === null || $candidate['size'] < $smallest['size']) {
                    $smallest = $candidate;
                }
                if ($limit > 0 && $candidate['size'] <= $limit) {
                    $chosen = $candidate;
                    break;
                }
            }
            $chosen ??= $smallest;

            $notice = null;
            if ($chosen['size'] >= $original) {
                // Nothing to gain (already optimised); hand back the original instead of a bigger file.
                $chosen = ['path' => $in, 'size' => $original];
                $notice = 'This PDF is already well optimised, so no smaller version could be made. It was left unchanged.';
            } elseif ($limit > 0 && $chosen['size'] > $limit) {
                $notice = 'The target size could not be reached. This is the smallest version possible.';
            }

            return Download::file($chosen['path'], $name.'-compressed.pdf', $original, $notice);
        });
    }

    /** @param  list<string>  $paths */
    private function mergeWithFpdi(array $paths, string $out): void
    {
        $pdf = new Fpdi();
        $pdf->SetAutoPageBreak(false);

        foreach ($paths as $path) {
            $pages = $pdf->setSourceFile($path);

            for ($page = 1; $page <= $pages; $page++) {
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);

                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);
            }
        }

        $pdf->Output('F', $out);
    }

    /** @param  list<string>  $paths */
    private function mergeWithGhostscript(string $gs, array $paths, string $out): void
    {
        $process = Binaries::run([
            $gs, '-sDEVICE=pdfwrite', '-dCompatibilityLevel=1.7', '-dNOPAUSE', '-dBATCH', '-dQUIET', '-dSAFER',
            '-sOutputFile='.$out, ...$paths,
        ], 300);

        if (! $process->isSuccessful() || ! is_file($out)) {
            throw new ToolException('The PDFs could not be merged. Are any of them password-protected or damaged?'.Binaries::errorText($process));
        }
    }

    private function ghostscript(string $gs, string $in, string $out, string $step): void
    {
        $args = [$gs, '-sDEVICE=pdfwrite', '-dCompatibilityLevel=1.4', '-dNOPAUSE', '-dBATCH', '-dQUIET', '-dSAFER'];

        if ($step === 'extreme') {
            array_push($args,
                '-dPDFSETTINGS=/screen',
                '-dDownsampleColorImages=true', '-dColorImageResolution=40',
                '-dDownsampleGrayImages=true', '-dGrayImageResolution=40',
                '-dDownsampleMonoImages=true', '-dMonoImageResolution=80',
            );
        } else {
            $args[] = '-dPDFSETTINGS=/'.$step; // printer = 300 dpi, ebook = 150 dpi, screen = 72 dpi
        }

        array_push($args, '-sOutputFile='.$out, $in);

        $process = Binaries::run($args, 300);

        if (! $process->isSuccessful() || ! is_file($out)) {
            throw new ToolException('This PDF could not be compressed. Is it password-protected or damaged?'.Binaries::errorText($process));
        }
    }

    private function assertPdf(string $path, string $label): void
    {
        $head = @file_get_contents($path, false, null, 0, 1024);

        if ($head === false || ! str_contains($head, '%PDF-')) {
            throw new ToolException("\"$label\" does not look like a valid PDF file.");
        }
    }
}
