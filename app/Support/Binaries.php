<?php

namespace App\Support;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Finds and runs the two free programs some tools rely on:
 *  - Ghostscript  -> compress PDF, and merge PDFs the built-in merger cannot read
 *  - LibreOffice  -> DOCX to PDF and PDF to DOCX
 *
 * They are found automatically (PATH or the usual install folders). To point to a custom
 * location, set GHOSTSCRIPT_PATH / LIBREOFFICE_PATH in .env.
 */
class Binaries
{
    public static function ghostscript(): ?string
    {
        return self::find(
            config('tools.paths.ghostscript'),
            ['gswin64c', 'gswin32c', 'gs'],
            [
                'C:/Program Files/gs/gs*/bin/gswin64c.exe',
                'C:/Program Files (x86)/gs/gs*/bin/gswin32c.exe',
                '/opt/homebrew/bin/gs',
                '/usr/local/bin/gs',
            ],
        );
    }

    public static function libreoffice(): ?string
    {
        $path = self::findLibreoffice();

        // On Windows, soffice.exe can return before the conversion is finished; soffice.com is
        // the console version of the same program and waits until it is done.
        if ($path && str_ends_with(strtolower($path), 'soffice.exe')) {
            $console = substr($path, 0, -4).'.com';
            if (is_file($console)) {
                return $console;
            }
        }

        return $path;
    }

    private static function findLibreoffice(): ?string
    {
        return self::find(
            config('tools.paths.libreoffice'),
            ['soffice', 'libreoffice'],
            [
                'C:/Program Files/LibreOffice/program/soffice.exe',
                'C:/Program Files (x86)/LibreOffice/program/soffice.exe',
                '/Applications/LibreOffice.app/Contents/MacOS/soffice',
            ],
        );
    }

    /** @param  list<string>  $command */
    public static function run(array $command, int $timeout = 180): Process
    {
        @set_time_limit($timeout + 30);

        // Ghostscript (and some other programs) need a writable temp folder and look for it in
        // these variables; a PHP web server on Windows does not always pass them on.
        $tmp = storage_path('app'.DIRECTORY_SEPARATOR.'tool-tmp');
        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }

        $process = new Process($command, null, ['TEMP' => $tmp, 'TMP' => $tmp, 'TMPDIR' => $tmp]);
        $process->setTimeout($timeout);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new ToolException('The conversion took too long and was stopped. Try a smaller file.');
        }

        return $process;
    }

    /** Last few lines of a failed program's output, for error messages. */
    public static function errorText(Process $process): string
    {
        $text = trim($process->getErrorOutput() ?: $process->getOutput());

        return $text === '' ? '' : ' ('.mb_substr(preg_replace('/\s+/', ' ', $text), 0, 250).')';
    }

    /**
     * @param  list<string>  $names
     * @param  list<string>  $globs
     */
    private static function find(?string $custom, array $names, array $globs): ?string
    {
        if ($custom && is_file($custom)) {
            return $custom;
        }

        $finder = new ExecutableFinder();
        foreach ($names as $name) {
            if ($found = $finder->find($name)) {
                return $found;
            }
        }

        foreach ($globs as $pattern) {
            $matches = glob($pattern);
            if ($matches) {
                rsort($matches); // newest version first

                return $matches[0];
            }
        }

        return null;
    }
}
