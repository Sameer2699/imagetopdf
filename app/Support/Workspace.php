<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * A private temporary folder for one request. It is deleted automatically
 * once the response has been sent, so nothing is kept on the server.
 */
class Workspace
{
    private function __construct(public readonly string $dir)
    {
    }

    public static function make(): self
    {
        $base = storage_path('app'.DIRECTORY_SEPARATOR.'tool-tmp');
        File::ensureDirectoryExists($base);

        $dir = $base.DIRECTORY_SEPARATOR.(string) Str::uuid();
        File::makeDirectory($dir, 0775, true);

        app()->terminating(fn () => File::deleteDirectory($dir));

        return new self($dir);
    }

    public function path(string $name = ''): string
    {
        return $name === '' ? $this->dir : $this->dir.DIRECTORY_SEPARATOR.$name;
    }

    public function makeDir(string $name): string
    {
        File::ensureDirectoryExists($path = $this->path($name));

        return $path;
    }

    /** Move an upload into the workspace under a safe name and return its full path. */
    public function store(UploadedFile $file, string $baseName): string
    {
        $ext = preg_replace('/[^a-z0-9]/', '', strtolower($file->getClientOriginalExtension()));
        $name = $baseName.($ext !== '' ? '.'.$ext : '');

        $file->move($this->dir, $name);

        return $this->path($name);
    }

    /** The uploaded file's name without extension, cleaned up for use in a download name. */
    public static function cleanName(UploadedFile $file, string $fallback = 'file'): string
    {
        $base = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[^\p{L}\p{N} ._-]+/u', '_', $base), ' ._-');

        return $base !== '' ? mb_substr($base, 0, 80) : $fallback;
    }
}
