<?php
/**
 * Design Cart AI Chat — article list model.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\Model;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use DesignCart\Library\Dcaichat\Content\ArticleRepository;
use DesignCart\Library\Dcaichat\Content\DocumentBuilder;
use DesignCart\Library\Dcaichat\Content\VectorStore;
use DesignCart\Library\Dcaichat\Integrations\Dcmagic\DcmagicOffers;
use DesignCart\Library\Dcaichat\Settings\Settings;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;

class ArticlesModel extends BaseDatabaseModel
{
    public function getItems(): array
    {
        if (!DcaichatHelper::boot()) {
            return [];
        }

        $catid    = $this->getActiveCategory();
        $articles = (new ArticleRepository())->publishedArticles($catid);
        $statuses = (new VectorStore())->statuses();
        $settings = new Settings();
        $model    = (string) $settings->embeddingConfig()['model'];
        $items    = [];

        foreach ($articles as $article) {
            $article->source       = 'article';
            $article->source_key   = (string) $article->id;
            $article->sort_date    = (string) ($article->modified ?: $article->created);
            $article->edit_url     = Route::_('index.php?option=com_content&task=article.edit&id=' . (int) $article->id, false);
            $this->applyVectorState($article, $statuses['article:' . $article->id] ?? null, $model);
            $items[] = $article;
        }

        // Offer pages from com_dcmagic are included only when that component
        // exists and no article category filter is active.
        if ($catid === 0) {
            $dcmagic = new DcmagicOffers();

            if ($dcmagic->isAvailable()) {
                foreach ($dcmagic->all() as $offer) {
                    $item = (object) [
                        'id'             => 0,
                        'source'         => 'dcmagic',
                        'source_key'     => (string) $offer['key'],
                        'title'          => (string) $offer['title'],
                        'category_title' => Text::_('COM_DCAICHAT_SOURCE_DCMAGIC')
                            . (!empty($offer['group']) ? ' · ' . $this->groupLabel((string) $offer['group']) : ''),
                        'language'       => (string) $offer['lang'],
                        'created'        => (string) $offer['modified'],
                        'modified'       => (string) $offer['modified'],
                        'sort_date'      => (string) $offer['modified'],
                        'edit_url'       => (string) $offer['edit_url'],
                    ];

                    $this->applyVectorState($item, $statuses['dcmagic:' . $offer['key']] ?? null, $model);
                    $items[] = $item;
                }
            }
        }

        return $items;
    }

    private function groupLabel(string $group): string
    {
        if ($group === '') {
            return '';
        }

        $key = 'COM_DCAICHAT_DCMAGIC_GROUP_' . strtoupper(str_replace('-', '_', $group));
        $label = Text::_($key);

        return $label !== $key ? $label : ucfirst($group);
    }

    private function applyVectorState(object $item, ?object $vector, string $model): void
    {
        $item->vector       = $vector;
        $item->vector_state = 'none';

        if (!$vector) {
            return;
        }

        $sourceModified = (string) $vector->source_modified;
        $modified       = (string) ($item->sort_date ?? '');

        $item->vector_state = ($sourceModified !== '' && $modified !== '' && $sourceModified < $modified)
            ? 'stale'
            : 'ready';

        if ($model !== '' && (string) $vector->model !== $model) {
            $item->vector_state = 'stale';
        }
    }

    public function getActiveCategory(): int
    {
        return Factory::getApplication()->getInput()->getInt('catid', 0);
    }

    public function getCategories(): array
    {
        if (!DcaichatHelper::boot()) {
            return [];
        }

        return (new ArticleRepository())->categoriesWithPublishedArticles();
    }

    public function getStats(): array
    {
        $items = $this->getItems();

        $ready = 0;
        $stale = 0;
        $offers = 0;
        $articles = 0;

        foreach ($items as $item) {
            if (($item->source ?? 'article') === 'dcmagic') {
                $offers++;
            } else {
                $articles++;
            }

            if ($item->vector_state === 'ready') {
                $ready++;
            } elseif ($item->vector_state === 'stale') {
                $stale++;
            }
        }

        return [
            'articles' => $articles,
            'offers'   => $offers,
            'total'    => count($items),
            'ready'    => $ready,
            'stale'    => $stale,
            'missing'  => max(0, count($items) - $ready - $stale),
        ];
    }
}
