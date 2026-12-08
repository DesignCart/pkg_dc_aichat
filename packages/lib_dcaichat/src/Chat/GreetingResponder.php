<?php
/**
 * Design Cart AI Chat — lightweight greeting responder.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Answers short greetings locally, without embeddings or a paid AI call.
 * Only messages made entirely of greeting words are matched, so a real
 * question such as "Cześć, ile kosztuje sklep?" still goes through RAG.
 */
final class GreetingResponder
{
    private const PL_WORDS = [
        'czesc', 'cześć', 'dzien', 'dzień', 'dobry', 'dobrej', 'witaj', 'witam',
        'hej', 'siema', 'czolem', 'czołem', 'pozdrowienia', 'usciski', 'uściski',
        'wieczor', 'wieczór',
    ];

    private const EN_WORDS = [
        'hello', 'hi', 'hey', 'good', 'morning', 'afternoon', 'evening',
        'greetings', 'howdy',
    ];

    public function reply(string $question): ?string
    {
        $normalized = $this->normalize($question);

        if ($normalized === '') {
            return null;
        }

        $words = preg_split('/\s+/u', $normalized) ?: [];
        $pl    = false;
        $en    = false;

        foreach ($words as $word) {
            $isPl = in_array($word, self::PL_WORDS, true);
            $isEn = in_array($word, self::EN_WORDS, true);

            if (!$isPl && !$isEn) {
                return null;
            }

            $pl = $pl || $isPl;
            $en = $en || $isEn;
        }

        $this->loadLanguage();

        // Ambiguous words like "hej"/"hey" use the current site language.
        if ($pl && !$en) {
            return Text::_('LIB_DCAICHAT_GREETING_REPLY_PL');
        }

        if ($en && !$pl) {
            return Text::_('LIB_DCAICHAT_GREETING_REPLY_EN');
        }

        return $this->siteLanguageIsPolish()
            ? Text::_('LIB_DCAICHAT_GREETING_REPLY_PL')
            : Text::_('LIB_DCAICHAT_GREETING_REPLY_EN');
    }

    private function normalize(string $question): string
    {
        $text = function_exists('mb_strtolower')
            ? mb_strtolower(trim($question), 'UTF-8')
            : strtolower(trim($question));
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    private function siteLanguageIsPolish(): bool
    {
        try {
            return stripos((string) Factory::getLanguage()->getTag(), 'pl') === 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function loadLanguage(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;

        try {
            Factory::getLanguage()->load('lib_dcaichat', JPATH_SITE);
        } catch (\Throwable $e) {
            // Labels fall back to their keys.
        }
    }
}
