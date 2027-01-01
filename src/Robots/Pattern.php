<?php

declare(strict_types=1);

namespace ParticleAcademy\XFiles\Robots;

/**
 * One robots.txt path pattern: "*" is any run of characters, a trailing "$"
 * anchors the end, and everything else is literal.
 *
 * @internal
 */
final class Pattern
{
    /**
     * Prefix match, or a whole match when anchored with "$".
     *
     * A robots.txt is someone else's text, so this walks the literal parts from
     * left to right and never goes back: taking the first occurrence of each part
     * is always enough. "*" does not cross a line feed, and "$" also accepts one
     * final line feed.
     */
    public static function matches(string $pattern, string $path): bool
    {
        $anchored = str_ends_with($pattern, '$');
        $parts = explode('*', $anchored ? substr($pattern, 0, -1) : $pattern);

        $first = array_shift($parts);
        if (! str_starts_with($path, $first)) {
            return false;
        }
        $position = strlen($first);
        if ($parts === []) {
            return ! $anchored || in_array(substr($path, $position), ['', "\n"], true);
        }

        $end = strpos($path, "\n", $position);
        if ($end !== false) {
            if ($anchored && $end !== strlen($path) - 1) {
                return false;
            }
            $path = substr($path, 0, $end);
        }

        $last = $anchored ? array_pop($parts) : '';
        foreach ($parts as $part) {
            $found = strpos($path, $part, $position);
            if ($found === false) {
                return false;
            }
            $position = $found + strlen($part);
        }

        return strlen($path) - $position >= strlen($last) && str_ends_with($path, $last);
    }
}
