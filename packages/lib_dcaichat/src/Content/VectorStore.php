<?php
/**
 * Design Cart AI Chat — persistence for article vectors.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Content;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

final class VectorStore
{
    private object $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get('DatabaseDriver');
    }

    public function get(string $source, string $key): ?object
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__dcaichat_vectors'))
            ->where($this->db->quoteName('source') . ' = ' . $this->db->quote($source))
            ->where($this->db->quoteName('source_key') . ' = ' . $this->db->quote($key));

        $this->db->setQuery($query);

        $row = $this->db->loadObject();

        return is_object($row) ? $row : null;
    }

    public static function statusKey(object $row): string
    {
        return (string) ($row->source ?? 'article') . ':' . (string) ($row->source_key ?? $row->article_id ?? '');
    }

    /**
     * @return array<string, object> keyed by source:source_key
     */
    public function statuses(): array
    {
        $query = $this->db->getQuery(true)
            ->select([
                'article_id', 'source', 'source_key', 'lang', 'provider', 'model', 'dims', 'checksum',
                'source_modified', 'created', 'modified', 'status', 'error',
            ])
            ->from($this->db->quoteName('#__dcaichat_vectors'));

        $this->db->setQuery($query);

        $out = [];

        foreach ((array) $this->db->loadObjectList() as $row) {
            $out[self::statusKey($row)] = $row;
        }

        return $out;
    }

    public function save(array $data): bool
    {
        $data['source']     = (string) ($data['source'] ?? 'article');
        $data['source_key'] = (string) ($data['source_key'] ?? $data['article_id'] ?? '');
        $existing           = $this->get($data['source'], $data['source_key']);
        $now                = Factory::getDate()->toSql();

        $data['modified'] = $now;

        if ($existing) {
            $data['id'] = (int) $existing->id;
            $object     = (object) $data;

            return (bool) $this->db->updateObject('#__dcaichat_vectors', $object, 'id');
        }

        $data['created'] = $now;
        $object          = (object) $data;

        return (bool) $this->db->insertObject('#__dcaichat_vectors', $object);
    }

    public function delete(string $source, string $key): void
    {
        $query = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__dcaichat_vectors'))
            ->where($this->db->quoteName('source') . ' = ' . $this->db->quote($source))
            ->where($this->db->quoteName('source_key') . ' = ' . $this->db->quote($key));

        $this->db->setQuery($query)->execute();
    }

    /**
     * Candidate vectors for a language. An article with language `*` is valid
     * everywhere; monolingual sites simply get all `*` rows.
     *
     * @return object[]
     */
    public function candidates(string $language = '*', string $model = ''): array
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__dcaichat_vectors'))
            ->where($this->db->quoteName('status') . ' = ' . $this->db->quote('ok'));

        if ($language !== '' && $language !== '*') {
            $query->where(
                '(' . $this->db->quoteName('lang') . ' = ' . $this->db->quote($language)
                . ' OR ' . $this->db->quoteName('lang') . ' = ' . $this->db->quote('*') . ')'
            );
        }

        if ($model !== '') {
            $query->where($this->db->quoteName('model') . ' = ' . $this->db->quote($model));
        }

        $this->db->setQuery($query);

        return (array) $this->db->loadObjectList();
    }

    public function counts(): array
    {
        $query = $this->db->getQuery(true)
            ->select([
                'COUNT(*) AS total',
                'SUM(CASE WHEN ' . $this->db->quoteName('status') . ' = ' . $this->db->quote('ok') . ' THEN 1 ELSE 0 END) AS ready',
            ])
            ->from($this->db->quoteName('#__dcaichat_vectors'));

        $this->db->setQuery($query);

        $row = $this->db->loadObject();

        return [
            'total' => (int) ($row->total ?? 0),
            'ready' => (int) ($row->ready ?? 0),
        ];
    }
}
