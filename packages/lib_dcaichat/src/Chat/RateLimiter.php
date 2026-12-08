<?php
/**
 * Design Cart AI Chat — per-session rate limiter.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

final class RateLimiter
{
    private object $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get('DatabaseDriver');
    }

    public function allows(string $session, int $limit, int $seconds = 60): bool
    {
        $limit = (int) $limit;

        if ($limit <= 0) {
            return true;
        }

        $session = substr(trim($session), 0, 64);

        if ($session === '') {
            return true;
        }

        try {
            $since = Factory::getDate('-' . max(5, $seconds) . ' seconds')->toSql();
            $query = $this->db->getQuery(true)
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__dcaichat_log'))
                ->where($this->db->quoteName('session') . ' = ' . $this->db->quote($session))
                ->where($this->db->quoteName('created') . ' >= ' . $this->db->quote($since));

            $this->db->setQuery($query);
            $count = (int) $this->db->loadResult();
        } catch (\Throwable $e) {
            return true;
        }

        return $count < $limit;
    }
}
