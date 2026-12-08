<?php
/**
 * Design Cart AI Chat — text helpers.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Support;

defined('_JEXEC') or die;

final class Text
{
    public static function plain(mixed $html, int $limit = 0): string
    {
        $text = (string) $html;
        $text = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', ' ', $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = trim($text);

        return $limit > 0 ? self::truncate($text, $limit) : $text;
    }

    public static function truncate(string $text, int $limit): string
    {
        if ($limit <= 0) {
            return $text;
        }

        if (function_exists('mb_substr')) {
            return mb_strlen($text, 'UTF-8') > $limit
                ? rtrim(mb_substr($text, 0, $limit, 'UTF-8')) . '…'
                : $text;
        }

        return strlen($text) > $limit ? rtrim(substr($text, 0, $limit)) . '...' : $text;
    }

    public static function length(string $text): int
    {
        return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    }

    public static function question(string $question, int $limit = 400): string
    {
        $question = trim(preg_replace('/\s+/u', ' ', $question) ?? $question);

        return self::truncate($question, $limit);
    }

    public static function jsonDecode(string $raw): ?array
    {
        $raw = trim($raw);
        $raw = preg_replace('/^```[a-z]*\s*|\s*```$/i', '', $raw) ?? $raw;
        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($raw, '{');
        $end   = strrpos($raw, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}
