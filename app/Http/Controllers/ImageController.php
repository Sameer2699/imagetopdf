<?php

namespace App\Http\Controllers;

use App\Support\Download;
use App\Support\Images;
use App\Support\JpegPadder;
use App\Support\ToolException;
use App\Support\Workspace;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ImageController extends Controller
{
    /** Change the image format (the "extension"). */
    public function convert(Request $request)
    {
        $data = $request->validate($this->imageRules() + [
            'format' => ['required', Rule::in(['jpg', 'png', 'webp', 'gif', 'bmp'])],
            'quality' => ['nullable', 'integer', 'between:1,100'],
        ]);

        return ToolException::guard(function () use ($request, $data) {
            $ws = Workspace::make();
            $quality = (int) ($data['quality'] ?? 90);
            $outputs = [];
            $original = 0;

            foreach ($request->file('images') as $i => $upload) {
                $original += $upload->getSize();

                $path = $ws->path("out$i.".$data['format']);
                file_put_contents($path, Images::encode(Images::load($upload->getRealPath()), $data['format'], $quality));

                $outputs[] = ['path' => $path, 'name' => Workspace::cleanName($upload, 'image').'.'.$data['format']];
            }

            return Download::many($ws, $outputs, 'converted-images.zip', $original);
        });
    }

    /** Change the width and height of a picture. */
    public function resize(Request $request)
    {
        $data = $request->validate($this->imageRules() + [
            'mode' => ['required', Rule::in(['pixels', 'percent'])],
            'width' => ['nullable', 'integer', 'between:1,10000'],
            'height' => ['nullable', 'integer', 'between:1,10000'],
            'percent' => ['nullable', 'integer', 'between:1,400'],
            'format' => ['required', Rule::in(['keep', 'jpg', 'png', 'webp'])],
            'quality' => ['nullable', 'integer', 'between:1,100'],
        ]);

        if ($data['mode'] === 'pixels' && empty($data['width']) && empty($data['height'])) {
            throw ValidationException::withMessages(['width' => 'Enter a width, a height, or both.']);
        }
        if ($data['mode'] === 'percent' && empty($data['percent'])) {
            throw ValidationException::withMessages(['percent' => 'Enter a percentage between 1 and 400.']);
        }

        return ToolException::guard(function () use ($request, $data) {
            $ws = Workspace::make();
            $quality = (int) ($data['quality'] ?? 90);
            $keepRatio = $request->boolean('keep_ratio');
            $outputs = [];
            $original = 0;
            $notice = null;

            foreach ($request->file('images') as $i => $upload) {
                $original += $upload->getSize();

                $image = Images::load($upload->getRealPath());
                $ow = imagesx($image);
                $oh = imagesy($image);

                if ($data['mode'] === 'percent') {
                    $nw = max(1, (int) round($ow * $data['percent'] / 100));
                    $nh = max(1, (int) round($oh * $data['percent'] / 100));
                } else {
                    $tw = (int) ($data['width'] ?? 0);
                    $th = (int) ($data['height'] ?? 0);

                    if ($keepRatio || ! $tw || ! $th) {
                        $ratio = match (true) {
                            $tw && $th => min($tw / $ow, $th / $oh), // fit inside the box
                            (bool) $tw => $tw / $ow,
                            default => $th / $oh,
                        };
                        $nw = max(1, (int) round($ow * $ratio));
                        $nh = max(1, (int) round($oh * $ratio));
                    } else {
                        [$nw, $nh] = [$tw, $th]; // exact size, picture may be stretched
                    }
                }

                if ($nw * $nh > 60_000_000) {
                    throw new ToolException('That size is too large to process. Choose a smaller width and height.');
                }

                $format = $data['format'] === 'keep' ? $this->extensionOf($upload->getClientOriginalExtension()) : $data['format'];
                $path = $ws->path("out$i.$format");
                file_put_contents($path, Images::encode(Images::resize($image, $nw, $nh), $format, $quality));

                $outputs[] = ['path' => $path, 'name' => Workspace::cleanName($upload, 'image').'.'.$format];
                $notice = "Resized from {$ow}x{$oh} to {$nw}x{$nh} pixels.";
            }

            return Download::many($ws, $outputs, 'resized-images.zip', $original, count($outputs) === 1 ? $notice : null);
        });
    }

    /** Make a JPG smaller than a limit, or bigger than a minimum size. */
    public function size(Request $request)
    {
        $data = $request->validate($this->imageRules() + [
            'mode' => ['required', Rule::in(['decrease', 'increase'])],
            'target' => ['required', 'numeric', 'min:1', 'max:102400'],
            'unit' => ['required', Rule::in(['KB', 'MB'])],
        ]);

        return ToolException::guard(function () use ($request, $data) {
            $ws = Workspace::make();
            $outputs = [];
            $notices = [];
            $original = 0;

            foreach ($request->file('images') as $i => $upload) {
                $original += $upload->getSize();
                $source = $upload->getRealPath();
                $isJpeg = in_array(strtolower($upload->getClientOriginalExtension()), ['jpg', 'jpeg'], true);

                if ($data['mode'] === 'decrease') {
                    // 1 KB = 1000 bytes here, so the result is under the limit however a website counts.
                    $limit = (int) floor($data['target'] * ($data['unit'] === 'MB' ? 1_000_000 : 1000));

                    if ($isJpeg && filesize($source) <= $limit) {
                        $bytes = file_get_contents($source);
                        $notices[] = 'This file was already under the limit, so it was left unchanged.';
                    } else {
                        $flat = Images::flatten(Images::load($source));
                        [$bytes, $w, $h, $quality] = Images::jpegUnder($flat, $limit);

                        $notices[] = ($w !== imagesx($flat) || $h !== imagesy($flat))
                            ? "Reduced to {$w}x{$h} pixels (quality $quality) to fit the limit."
                            : "Quality lowered to $quality to fit the limit.";
                    }
                } else {
                    // 1 KB = 1024 bytes here, so the result is at least the minimum however a website counts.
                    $minimum = (int) ceil($data['target'] * ($data['unit'] === 'MB' ? 1_048_576 : 1024));

                    $bytes = $isJpeg
                        ? file_get_contents($source) // keep the original picture exactly as it is
                        : Images::jpegBytes(Images::flatten(Images::load($source)), 95);

                    if (strlen($bytes) >= $minimum) {
                        $notices[] = 'This file was already at least that large, so it was left unchanged.';
                    } else {
                        $bytes = JpegPadder::pad($bytes, $minimum);
                        $notices[] = 'Size increased by adding invisible padding data. The picture itself is unchanged.';
                    }
                }

                $path = $ws->path("out$i.jpg");
                file_put_contents($path, $bytes);
                $outputs[] = ['path' => $path, 'name' => Workspace::cleanName($upload, 'image').'.jpg'];
            }

            return Download::many($ws, $outputs, 'jpg-files.zip', $original, count($outputs) === 1 ? $notices[0] : null);
        });
    }

    /** @return array<string, array<int, mixed>> */
    private function imageRules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:30'],
            'images.*' => ['required', 'file', 'extensions:jpg,jpeg,png,webp,gif,bmp', 'max:30720'],
        ];
    }

    private function extensionOf(string $ext): string
    {
        $ext = strtolower($ext);

        return $ext === 'jpeg' ? 'jpg' : $ext;
    }
}
