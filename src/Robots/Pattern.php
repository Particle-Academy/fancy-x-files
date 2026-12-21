<?php

declare(strict_types=1);

namespace ParticleAcademy\XFiles\Robots;

use ParticleAcademy\XFiles\Support\Line;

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

    /**
     * Would this Allow win over the Disallow of a protected path, either for the
     * path itself or for everything under it?
     *
     * A narrower Allow, such as "/admin/public" under "/admin", does not count.
     */
    public static function reopens(string $allow, string $protected): bool
    {
        if ($allow === $protected) {
            return true;
        }

        $allow = self::effective($allow);
        $protected = self::effective($protected);
        if ($protected === '' || strlen($allow) < strlen($protected)) {
            return false; // the longest rule wins, so this Allow never does
        }

        $anchored = str_ends_with($protected, '$');
        $path = str_replace('*', '', $anchored ? substr($protected, 0, -1) : $protected);

        return self::matches($allow, $path)
            || (! $anchored && (self::matches($allow, $path.'/') || self::matches($allow, $path.'?')));
    }

    /**
     * The pattern a crawler reads from a rule line: no comment, no outer spaces,
     * and no needless percent-encoding ("%61" is "a").
     */
    private static function effective(string $pattern): string
    {
        $pattern = trim(explode('#', Line::single($pattern), 2)[0]);

        return (string) preg_replace_callback(
            '/%(2[DE]|3\d|[46][1-9A-F]|[57][\dA]|5F|7E)/i',
            static fn (array $match): string => chr((int) hexdec($match[1])),
            $pattern,
        );
    }
}
