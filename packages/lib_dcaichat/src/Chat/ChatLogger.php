<?php
/**
 * Design Cart AI Chat — question log (cache, limits, calibration).
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Support\Text;
use Joomla\CMS\Factory;

final class ChatLogger
{
    private object $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get('DatabaseDriver');
    }

    public function hash(string $question, string $language): string
    {
        $question = strtolower(trim(preg_replace('/\s+/u', ' ', $question) ?? $question));

        return md5($question . '|' . $language);
    }

    /**
     * Recent conversation turns for a session, oldest first.
     *
     * @return array<int, array{role:string,content:string}>
     */
    public function history(string $session, string $language, int $limit = 6, string $conversation = ''): array
    {
        $session      = substr(trim($session), 0, 64);
        $conversation = substr(trim($conversation), 0, 64);
        $limit   = max(0, min(20, $limit));

        if (($session === '' && $conversation === '') || $limit === 0) {
            return [];
        }

        try {
            $query = $this->db->getQuery(true)
                ->select(['question', 'answer'])
                ->from($this->db->quoteName('#__dcaichat_log'))
                ->where(
                    $conversation !== ''
                        ? $this->db->quoteName('conversation') . ' = ' . $this->db->quote($conversation)
                        : $this->db->quoteName('session') . ' = ' . $this->db->quote($session)
                )
                ->where($this->db->quoteName('lang') . ' = ' . $this->db->quote($language))
                ->where($this->db->quoteName('status') . ' = ' . $this->db->quote('ok'))
                ->where($this->db->quoteName('question') . ' <> ' . $this->db->quote(''))
                ->where($this->db->quoteName('answer') . ' <> ' . $this->db->quote(''))
                ->order($this->db->quoteName('id') . ' DESC');

            $this->db->setQuery($query, 0, $limit);
            $rows = (array) $this->db->loadObjectList();
        } catch (\Throwable $e) {
            return [];
        }

        $turns = [];
        $chars = 0;

        foreach ($rows as $row) {
            $question = Text::truncate(trim((string) $row->question), 500);
            $answer   = Text::truncate(trim((string) $row->answer), 700);

            if ($question === '' || $answer === '') {
                continue;
            }

            $chars += Text::length($question) + Text::length($answer);

            if ($chars > 4000 && $turns !== []) {
                break;
            }

            $turns[] = ['role' => 'user', 'content' => $question];
            $turns[] = ['role' => 'assistant', 'content' => $answer];
        }

        return array_reverse($turns);
    }

    public function log(array $data): void
    {
        try {
            $row = (object) [
                'session'       => substr((string) ($data['session'] ?? ''), 0, 64),
                'conversation'  => substr((string) ($data['conversation'] ?? ''), 0, 64),
                'ip'            => substr((string) ($data['ip'] ?? ''), 0, 45),
                'lang'          => (string) ($data['lang'] ?? '*'),
                'question'      => (string) ($data['question'] ?? ''),
                'question_hash' => (string) ($data['question_hash'] ?? ''),
                'answer'        => (string) ($data['answer'] ?? ''),
                'sources'       => (string) ($data['sources'] ?? '[]'),
                'unknown'       => !empty($data['unknown']) ? 1 : 0,
                'score'         => (float) ($data['score'] ?? 0),
                'hits'          => (int) ($data['hits'] ?? 0),
                'top'           => (string) ($data['top'] ?? '[]'),
                'model'         => substr((string) ($data['model'] ?? ''), 0, 190),
                'duration_ms'   => (int) ($data['duration_ms'] ?? 0),
                'status'        => in_array($data['status'] ?? 'ok', ['ok', 'error'], true) ? $data['status'] : 'ok',
                'created'       => Factory::getDate()->toSql(),
            ];

            $this->db->insertObject('#__dcaichat_log', $row);
        } catch (\Throwable $e) {
            // Logging must never break an answer.
        }
    }
}
