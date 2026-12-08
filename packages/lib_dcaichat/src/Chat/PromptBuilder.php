<?php
/**
 * Design Cart AI Chat — prompt construction.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

final class PromptBuilder
{
    public function system(string $basePrompt): string
    {
        return trim($basePrompt) . "\n\n"
            . "ZASADY ODPOWIEDZI:\n"
            . "- korzystaj wyłącznie z KONTEKSTU poniżej,\n"
            . "- jeśli kontekst nie odpowiada na pytanie, zwróć {\"unknown\": true},\n"
            . "- nie wymyślaj danych, których nie ma w kontekście,\n"
            . "- odpowiedz w języku pytania użytkownika,\n"
            . "- odpowiedź ma być zwięzła (maksymalnie kilka akapitów),\n"
            . "- zwróć WYŁĄCZNIE poprawny JSON w formacie:\n"
            . "{\"answer\": \"tekst odpowiedzi\", \"unknown\": false, \"used\": [1,2]}";
    }

    /**
     * @param array $hits Search hits (title, url, excerpt).
     */
    public function user(string $question, array $hits): string
    {
        $blocks = [];

        foreach (array_values($hits) as $index => $hit) {
            $block = '[' . ($index + 1) . '] ' . trim((string) ($hit['title'] ?? ''));

            if (!empty($hit['url'])) {
                $block .= "\nURL: " . (string) $hit['url'];
            }

            $block .= "\n" . trim((string) ($hit['excerpt'] ?? ''));
            $blocks[] = $block;
        }

        return "PYTANIE UŻYTKOWNIKA:\n" . trim($question)
            . "\n\nKONTEKST:\n" . implode("\n\n", $blocks);
    }
}
