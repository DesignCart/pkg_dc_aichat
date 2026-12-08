<?php
/**
 * Design Cart AI Chat — colour contrast helper.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Support;

defined('_JEXEC') or die;

final class Color
{
    /**
     * Normalise a CSS hex colour to #rrggbb. Anything unrecognised returns
     * the provided fallback.
     */
    public static function normalise(string $color, string $fallback = '#ffffff'): string
    {
        $color = trim($color);

        if (preg_match('/^#([0-9a-f]{3})$/i', $color, $m)) {
            return '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
        }

        if (preg_match('/^#([0-9a-f]{6})$/i', $color)) {
            return strtolower($color);
        }

        return $fallback;
    }

    /**
     * Return a readable foreground colour for a background. Used by the
     * "Powered by" link, whose colour must always be the inverse of the chat
     * background and is computed at render time.
     */
    public static function contrast(string $background): string
    {
        $hex = ltrim(self::normalise($background), '#');

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // Rec. 709 relative luminance.
        $luminance = (0.2126 * self::channel($r)) + (0.7152 * self::channel($g)) + (0.0722 * self::channel($b));

        return $luminance > 0.5 ? '#111827' : '#ffffff';
    }

    private static function channel(int $value): float
    {
        $value /= 255;

        return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }
}
