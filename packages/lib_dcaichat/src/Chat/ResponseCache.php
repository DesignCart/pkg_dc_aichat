<?php
/**
 * Design Cart AI Chat — cache of identical questions.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

final class ResponseCache
{
    private object $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get('DatabaseDriver');
    }

    public function get(string $hash, string $language, int $ttl): ?array
    {
        if ($ttl <= 0 || $hash === '') {
            return null;
        }

        $since = Factory::getDate('-' . $ttl . ' seconds')->toSql();

        try {
            $query = $this->db->getQuery(true)
                ->select(['answer', 'unknown', 'sources'])
                ->from($this->db->quoteName('#__dcaichat_log'))
                ->where($this->db->quoteName('question_hash') . ' = ' . $this->db->quote($hash))
                ->where($this->db->quoteName('lang') . ' = ' . $this->db->quote($language))
                ->where($this->db->quoteName('status') . ' = ' . $this->db->quote('ok'))
                ->where($this->db->quoteName('created') . ' >= ' . $this->db->quote($since))
                ->order($this->db->quoteName('id') . ' DESC');

            $this->db->setQuery($query, 0, 1);
            $row = $this->db->loadObject();
        } catch (\Throwable $e) {
            return null;
        }

        if (!is_object($row)) {
            return null;
        }

        $sources = [];

        if (!empty($row->sources)) {
            $decoded = json_decode((string) $row->sources, true);

            if (is_array($decoded)) {
                $sources = $decoded;
            }
        }

        return [
            'answer'  => (string) $row->answer,
            'unknown' => !empty($row->unknown),
            'sources' => $sources,
        ];
    }
}
