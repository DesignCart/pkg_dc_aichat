<?php
/**
 * Design Cart AI Chat — Joomla article repository.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Content;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;

final class ArticleRepository
{
    private object $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get('DatabaseDriver');
    }

    /**
     * Columns needed by vectorisation, search and the admin list.
     */
    public function find(int $id): ?object
    {
        $query = $this->db->getQuery(true)
            ->select([
                'a.id', 'a.title', 'a.alias', 'a.catid', 'a.language', 'a.state',
                'a.access', 'a.publish_up', 'a.publish_down', 'a.created', 'a.modified',
                'a.introtext', 'a.fulltext', 'a.metadesc', 'a.metakey', 'a.images',
                'c.title AS category_title', 'c.alias AS category_alias',
            ])
            ->from($this->db->quoteName('#__content', 'a'))
            ->join('LEFT', $this->db->quoteName('#__categories', 'c') . ' ON c.id = a.catid')
            ->where($this->db->quoteName('a.id') . ' = ' . (int) $id);

        $this->db->setQuery($query);

        $row = $this->db->loadObject();

        return is_object($row) ? $row : null;
    }

    /**
     * @param int[] $ids
     * @return array<int, object>
     */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select([
                'a.id', 'a.title', 'a.alias', 'a.catid', 'a.language', 'a.state',
                'a.access', 'a.publish_up', 'a.publish_down', 'a.created', 'a.modified',
                'a.introtext', 'a.fulltext', 'a.metadesc', 'a.metakey', 'a.images',
                'c.title AS category_title', 'c.alias AS category_alias',
            ])
            ->from($this->db->quoteName('#__content', 'a'))
            ->join('LEFT', $this->db->quoteName('#__categories', 'c') . ' ON c.id = a.catid')
            ->whereIn($this->db->quoteName('a.id'), $ids);

        $this->db->setQuery($query);

        $out = [];

        foreach ((array) $this->db->loadObjectList() as $row) {
            $out[(int) $row->id] = $row;
        }

        return $out;
    }

    /**
     * Titles for a set of articles, used for lightweight lexical ranking.
     *
     * @param int[] $ids
     * @return array<int, string>
     */
    public function titlesByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select(['a.id', 'a.title'])
            ->from($this->db->quoteName('#__content', 'a'))
            ->whereIn($this->db->quoteName('a.id'), $ids);

        $this->db->setQuery($query);

        $out = [];

        foreach ((array) $this->db->loadObjectList() as $row) {
            $out[(int) $row->id] = (string) $row->title;
        }

        return $out;
    }

    /**
     * All published articles for the admin "Treści" screen.
     */
    public function publishedArticles(int $catid = 0): array
    {
        $query = $this->db->getQuery(true)
            ->select([
                'a.id', 'a.title', 'a.alias', 'a.catid', 'a.language', 'a.created', 'a.modified',
                'c.title AS category_title',
            ])
            ->from($this->db->quoteName('#__content', 'a'))
            ->join('LEFT', $this->db->quoteName('#__categories', 'c') . ' ON c.id = a.catid')
            ->where($this->db->quoteName('a.state') . ' = 1')
            ->order($this->db->quoteName('a.created') . ' DESC, ' . $this->db->quoteName('a.id') . ' DESC');

        if ($catid > 0) {
            $query->where($this->db->quoteName('a.catid') . ' = ' . (int) $catid);
        }

        $this->db->setQuery($query);

        return (array) $this->db->loadObjectList();
    }

    /**
     * Categories that actually contain published articles, with counts.
     * Used by the category filter in the admin "Treści" screen.
     *
     * @return object[]
     */
    public function categoriesWithPublishedArticles(): array
    {
        $query = $this->db->getQuery(true)
            ->select([
                'c.id', 'c.title', 'c.alias', 'c.level', 'COUNT(a.id) AS article_count',
            ])
            ->from($this->db->quoteName('#__categories', 'c'))
            ->join('INNER', $this->db->quoteName('#__content', 'a') . ' ON a.catid = c.id')
            ->where($this->db->quoteName('a.state') . ' = 1')
            ->where($this->db->quoteName('c.extension') . ' = ' . $this->db->quote('com_content'))
            ->group($this->db->quoteName('c.id'))
            ->group($this->db->quoteName('c.title'))
            ->group($this->db->quoteName('c.alias'))
            ->group($this->db->quoteName('c.level'))
            ->order($this->db->quoteName('c.title') . ' ASC');

        $this->db->setQuery($query);

        return (array) $this->db->loadObjectList();
    }

    public function isPublished(object $article): bool
    {
        if ((int) ($article->state ?? 0) !== 1) {
            return false;
        }

        $now = Factory::getDate()->toSql();

        if (!empty($article->publish_up) && $article->publish_up !== $this->db->getNullDate() && $article->publish_up > $now) {
            return false;
        }

        if (!empty($article->publish_down) && $article->publish_down !== $this->db->getNullDate() && $article->publish_down < $now) {
            return false;
        }

        return $this->isAccessible((int) ($article->access ?? 1));
    }

    private function isAccessible(int $access): bool
    {
        try {
            $identity = Factory::getApplication()->getIdentity();
            $levels   = $identity ? $identity->getAuthorisedViewLevels() : [1];

            return in_array($access, array_map('intval', (array) $levels), true);
        } catch (\Throwable $e) {
            return $access === 1;
        }
    }

    /**
     * Public image URL for an article: the intro/full image, or the first inline
     * image as a fallback. Used as a thumbnail next to answer sources.
     */
    public function imageUrl(object $article): string
    {
        $images = json_decode((string) ($article->images ?? ''), true);

        if (is_array($images)) {
            foreach (['image_intro', 'image_fulltext'] as $key) {
                $image = trim((string) ($images[$key] ?? ''));

                if ($image !== '') {
                    return $this->normaliseImageUrl($image);
                }
            }
        }

        $text = (string) ($article->introtext ?? '') . (string) ($article->fulltext ?? '');

        if (preg_match('#<img[^>]+src=["\']([^"\']+)["\']#i', $text, $match)) {
            return $this->normaliseImageUrl(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return '';
    }

    private function normaliseImageUrl(string $image): string
    {
        $image = trim($image);

        if ($image === '') {
            return '';
        }

        // Joomla stores the image path followed by a metadata fragment.
        $image = preg_replace('/#joomlaImage:.*$/i', '', $image) ?? $image;
        $image = preg_replace('#^#joomlaImage://local-images/#i', 'images/', $image) ?? $image;
        $image = preg_replace('#^local-images/#i', 'images/', $image) ?? $image;

        if ($image === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $image) || str_starts_with($image, '//')) {
            return $image;
        }

        if (str_starts_with($image, '/')) {
            return rtrim(Uri::root(), '/') . $image;
        }

        return rtrim(Uri::root(), '/') . '/' . ltrim($image, '/');
    }

    public function currentLanguage(): string
    {
        try {
            return (string) Factory::getLanguage()->getTag();
        } catch (\Throwable $e) {
            return '*';
        }
    }

    public function url(object $article): string
    {
        try {
            $link = RouteHelper::getArticleRoute(
                (int) $article->id,
                (int) $article->catid,
                (string) ($article->language ?? '*')
            );

            return (string) Route::_($link, false);
        } catch (\Throwable $e) {
            return '';
        }
    }
}
