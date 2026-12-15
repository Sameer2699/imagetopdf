<?php

namespace App\Support;

/**
 * Makes a JPEG file bigger by adding invisible comment blocks (standard JPEG "COM" segments)
 * in front of the picture data. The image itself is not changed in any way.
 */
class JpegPadder
{
    public static function pad(string $jpeg, int $targetBytes): string
    {
        $missing = $targetBytes - strlen($jpeg);
        if ($missing <= 0) {
            return $jpeg;
        }

        $at = self::startOfScan($jpeg);

        $padding = '';
        while ($missing >= 5) { // a segment needs 4 header bytes plus at least 1 data byte
            $data = min($missing - 4, 65533);
            $rest = $missing - $data - 4;
            if ($rest > 0 && $rest < 5) {
                $data -= (5 - $rest); // never leave a remainder too small for another segment
            }

            $padding .= "\xFF\xFE".pack('n', $data + 2).str_repeat(' ', $data);
            $missing -= $data + 4;
        }

        // 1-4 spare bytes cannot hold a segment; zeros after the end marker are ignored by viewers.
        return substr($jpeg, 0, $at).$padding.substr($jpeg, $at).str_repeat("\0", $missing);
    }

    /** Offset of the "start of scan" marker, where the compressed picture data begins. */
    private static function startOfScan(string $jpeg): int
    {
        $len = strlen($jpeg);
        if ($len < 4 || $jpeg[0] !== "\xFF" || $jpeg[1] !== "\xD8") {
            throw new ToolException('This is not a valid JPEG file.');
        }

        $pos = 2;
        while ($pos + 4 <= $len) {
            if ($jpeg[$pos] !== "\xFF") {
                break;
            }

            $marker = ord($jpeg[$pos + 1]);

            if ($marker === 0xDA) {
                return $pos;
            }
            if ($marker === 0xFF) { // fill byte
                $pos++;

                continue;
            }
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) { // markers without a length
                $pos += 2;

                continue;
            }

            $pos += 2 + ((ord($jpeg[$pos + 2]) << 8) | ord($jpeg[$pos + 3]));
        }

        throw new ToolException('Could not read this JPEG file.');
    }
}
