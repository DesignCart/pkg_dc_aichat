<?php
/**
 * Design Cart AI Chat — parses the model answer.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Support\Text;

final class AnswerParser
{
    /**
     * @return array{answer:string,unknown:bool,used:int[]}
     */
    public function parse(string $raw, int $answerChars = 700): array
    {
        $out = [
            'answer'  => '',
            'unknown' => false,
            'used'    => [],
        ];

        $decoded = Text::jsonDecode($raw);

        if (is_array($decoded)) {
            if (!empty($decoded['unknown'])) {
                $out['unknown'] = true;
                return $out;
            }

            $out['answer'] = trim((string) ($decoded['answer'] ?? ''));

            if (isset($decoded['used']) && is_array($decoded['used'])) {
                foreach ($decoded['used'] as $index) {
                    $index = (int) $index;

                    if ($index > 0) {
                        $out['used'][] = $index;
                    }
                }
            }
        } else {
            $out['answer'] = trim($raw);
        }

        $out['answer'] = trim(preg_replace('/^```[a-z]*\s*|\s*```$/i', '', $out['answer']) ?? $out['answer']);

        if ($out['answer'] === '') {
            $out['unknown'] = true;
            return $out;
        }

        $out['answer'] = Text::truncate($out['answer'], max(120, $answerChars));

        return $out;
    }
}
