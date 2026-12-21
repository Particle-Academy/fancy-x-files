<?php

declare(strict_types=1);

namespace ParticleAcademy\XFiles\Support;

/**
 * Keeps one output line on one line, so a value from a config, a CMS or a user
 * can never add a directive of its own.
 *
 * @internal
 */
final class Line
{
    private const array BREAKS = ["\r", "\x0B", "\x0C", "\xC2\x85", "\xE2\x80\xA8", "\xE2\x80\xA9"];

    /**
     * Turn each run of line breaks (CR, LF, VT, FF, NEL, U+2028, U+2029) into one
     * space. Works on bytes, so text that is not valid UTF-8 is handled too.
     */
    public static function single(string $text): string
    {
        return (string) preg_replace('/\n+/', ' ', str_replace(self::BREAKS, "\n", $text));
    }
}
