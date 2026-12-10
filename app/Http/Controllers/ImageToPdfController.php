<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ImageToPdfController extends Controller
{
    // Page sizes in CSS pixels (96 dpi): [width, height] in portrait
    private const PAGES = [
        'a4'     => [794, 1123],
        'letter' => [816, 1056],
    ];

    public function index()
    {
        return view('image-to-pdf.index');
    }

    public function convert(Request $request)
    {
        $data = $request->validate([
            'images'      => 'required|array|min:1|max:20',
            'images.*'    => 'required|file|mimes:jpg,jpeg,png|max:10240', // 10 MB each
            'page_size'   => 'required|in:a4,letter',
            'orientation' => 'required|in:portrait,landscape',
            'fit'         => 'required|in:fit,full',
        ]);

        [$pw, $ph] = self::PAGES[$data['page_size']];
        if ($data['orientation'] === 'landscape') {
            [$pw, $ph] = [$ph, $pw];
        }

        $margin = $data['fit'] === 'full' ? 0 : 24;
        $boxW = $pw - 2 * $margin;
        $boxH = $ph - 2 * $margin;

        $items = [];
        foreach ($request->file('images') as $file) {
            $path = $file->getRealPath();
            $size = @getimagesize($path);
            if (! $size) {
                continue;
            }
            [$w, $h] = $size;

            // Scale to fit inside the page box (keep aspect ratio)
            // "full" = stretch up to fill the page; "fit" = never enlarge past original size
            $scale = $data['fit'] === 'full'
                ? min($boxW / $w, $boxH / $h)
                : min($boxW / $w, $boxH / $h, 1);

            $items[] = [
                'src'    => 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($path)),
                'width'  => (int) floor($w * $scale),
                'height' => (int) floor($h * $scale),
            ];
        }

        abort_if(empty($items), 422, 'No valid images were uploaded.');

        $pdf = Pdf::loadView('image-to-pdf.pdf', [
            'items'  => $items,
            'margin' => $margin,
            'boxW'   => $boxW,
            'boxH'   => $boxH,
        ])->setPaper($data['page_size'], $data['orientation']);

        // Nothing is saved on the server: the PDF streams straight to the browser.
        return $pdf->download('converted-' . now()->format('Ymd-His') . '.pdf');
    }
}
