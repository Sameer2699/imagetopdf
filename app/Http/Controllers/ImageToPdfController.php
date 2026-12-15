<?php

namespace App\Http\Controllers;

use App\Support\Download;
use App\Support\Images;
use App\Support\ToolException;
use App\Support\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use setasign\Fpdi\Fpdi;

class ImageToPdfController extends Controller
{
    /** Portrait page sizes in millimetres. */
    private const PAPERS = [
        'a3' => [297, 420],
        'a4' => [210, 297],
        'a5' => [148, 210],
        'letter' => [215.9, 279.4],
        'legal' => [215.9, 355.6],
    ];

    private const MARGINS = ['none' => 0, 'small' => 5, 'normal' => 10];

    public function run(Request $request)
    {
        $data = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:30'],
            'images.*' => ['required', 'file', 'extensions:jpg,jpeg,png,webp,gif,bmp', 'max:20480'],
            'page_size' => ['required', Rule::in(['original', ...array_keys(self::PAPERS)])],
            'orientation' => ['required', Rule::in(['auto', 'portrait', 'landscape'])],
            'margin' => ['required', Rule::in(array_keys(self::MARGINS))],
        ]);

        return ToolException::guard(function () use ($request, $data) {
            $ws = Workspace::make();
            $margin = self::MARGINS[$data['margin']];

            $pdf = new Fpdi();
            $pdf->SetAutoPageBreak(false);
            $pdf->SetMargins(0, 0, 0);

            $originalSize = 0;

            foreach ($request->file('images') as $i => $upload) {
                $originalSize += $upload->getSize();
                [$file, $w, $h] = $this->prepareImage($ws, $upload, $i);

                if ($data['page_size'] === 'original') {
                    // The page is exactly as big as the picture (plus the margin, if any).
                    $iw = $w * 25.4 / 96;
                    $ih = $h * 25.4 / 96;
                    $longest = max($iw, $ih);
                    if ($longest > 420) { // keep huge photos at a sensible page size
                        $iw *= 420 / $longest;
                        $ih *= 420 / $longest;
                    }

                    $pageW = $iw + 2 * $margin;
                    $pageH = $ih + 2 * $margin;
                    [$x, $y, $drawW, $drawH] = [$margin, $margin, $iw, $ih];
                } else {
                    [$pageW, $pageH] = self::PAPERS[$data['page_size']];

                    $landscape = match ($data['orientation']) {
                        'landscape' => true,
                        'portrait' => false,
                        default => $w > $h, // auto: follow the picture
                    };
                    if ($landscape) {
                        [$pageW, $pageH] = [$pageH, $pageW];
                    }

                    $fit = min(($pageW - 2 * $margin) / $w, ($pageH - 2 * $margin) / $h);
                    $drawW = $w * $fit;
                    $drawH = $h * $fit;
                    [$x, $y] = [($pageW - $drawW) / 2, ($pageH - $drawH) / 2];
                }

                $pdf->AddPage($pageW > $pageH ? 'L' : 'P', [min($pageW, $pageH), max($pageW, $pageH)]);
                $pdf->Image($file, $x, $y, $drawW, $drawH);
            }

            $out = $ws->path('result.pdf');
            $pdf->Output('F', $out);

            return Download::file($out, 'images-'.now()->format('Ymd-His').'.pdf', $originalSize);
        });
    }

    /**
     * Get the picture into a form the PDF writer accepts: a plain JPG or PNG, upright,
     * with no transparency. Untouched JPGs are used as they are (no quality loss).
     *
     * @return array{0: string, 1: int, 2: int} [file path, width, height]
     */
    private function prepareImage(Workspace $ws, UploadedFile $upload, int $i): array
    {
        $source = $upload->getRealPath();
        $isJpeg = in_array(strtolower($upload->getClientOriginalExtension()), ['jpg', 'jpeg'], true);

        $image = Images::load($source);
        $w = imagesx($image);
        $h = imagesy($image);

        if ($isJpeg && Images::orientation($source) <= 1) {
            $path = $ws->path("img$i.jpg");
            copy($source, $path);
        } elseif ($isJpeg) {
            $path = $ws->path("img$i.jpg");
            file_put_contents($path, Images::jpegBytes(Images::flatten($image), 92));
        } else {
            $path = $ws->path("img$i.png");
            file_put_contents($path, Images::pngBytes(Images::flatten($image)));
        }

        return [$path, $w, $h];
    }
}
