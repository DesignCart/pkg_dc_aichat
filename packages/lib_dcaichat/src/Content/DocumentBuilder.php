<?php
/**
 * Design Cart AI Chat — builds the text that is vectorised for an article.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Content;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Support\Text;

final class DocumentBuilder
{
    /**
     * A single source of truth for vectorisation and staleness checks.
     */
    public function build(object $article, int $maxChars = 6000): string
    {
        $parts = [
            (string) ($article->title ?? ''),
            (string) ($article->category_title ?? ''),
            (string) ($article->metadesc ?? ''),
            (string) ($article->metakey ?? ''),
            (string) ($article->introtext ?? ''),
            (string) ($article->fulltext ?? ''),
        ];

        $text = Text::plain(implode("\n", $parts), $maxChars);

        return trim($text);
    }

    public function checksum(object $article, int $maxChars = 6000): string
    {
        return md5($this->build($article, $maxChars));
    }

    public function sourceModified(object $article): string
    {
        $modified = (string) ($article->modified ?? '');
        $created  = (string) ($article->created ?? '');

        if ($modified === '' || $modified === '0000-00-00 00:00:00') {
            return $created;
        }

        return $modified;
    }

    public function language(object $article): string
    {
        $language = trim((string) ($article->language ?? ''));

        return $language === '' ? '*' : $language;
    }
}
