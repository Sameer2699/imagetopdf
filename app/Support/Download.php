<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Download
{
    /** Send one finished file to the browser. */
    public static function file(string $path, string $name, ?int $originalSize = null, ?string $notice = null): BinaryFileResponse
    {
        $headers = ['X-Result-Size' => (string) filesize($path)];

        if ($originalSize !== null) {
            $headers['X-Original-Size'] = (string) $originalSize;
        }
        if ($notice) {
            $headers['X-Notice'] = preg_replace('/[^\x20-\x7E]/', '', $notice); // headers must be plain ASCII
        }

        return response()->download($path, $name, $headers);
    }

    /**
     * One result is sent as it is; several results are sent together as a ZIP file.
     *
     * @param  list<array{path: string, name: string}>  $outputs
     */
    public static function many(Workspace $ws, array $outputs, string $zipName, ?int $originalSize = null, ?string $notice = null): BinaryFileResponse
    {
        if (count($outputs) === 1) {
            return self::file($outputs[0]['path'], $outputs[0]['name'], $originalSize, $notice);
        }

        if (! class_exists(\ZipArchive::class)) {
            throw new ToolException('To download several files at once, enable the PHP "zip" extension (remove the ";" before extension=zip in php.ini). Or process one file at a time.');
        }

        $zipPath = $ws->path('result.zip');
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new ToolException('Could not create the ZIP file.');
        }

        $used = [];
        foreach ($outputs as $output) {
            $zip->addFile($output['path'], self::uniqueName($output['name'], $used));
        }
        $zip->close();

        return self::file($zipPath, $zipName, null, $notice);
    }

    /** @param  array<string, true>  $used */
    private static function uniqueName(string $name, array &$used): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $candidate = $name;

        for ($n = 2; isset($used[strtolower($candidate)]); $n++) {
            $candidate = "$base ($n)".($ext !== '' ? ".$ext" : '');
        }

        $used[strtolower($candidate)] = true;

        return $candidate;
    }
}
