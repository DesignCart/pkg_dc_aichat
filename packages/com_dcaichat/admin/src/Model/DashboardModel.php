<?php
/**
 * Design Cart AI Chat — dashboard model.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\Model;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use DesignCart\Library\Dcaichat\Content\ArticleRepository;
use DesignCart\Library\Dcaichat\Content\VectorStore;
use DesignCart\Library\Dcaichat\Settings\Settings;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class DashboardModel extends BaseDatabaseModel
{
    public function getStats(): array
    {
        if (!DcaichatHelper::boot()) {
            return [
                'articles' => 0,
                'vectors'  => 0,
                'enabled'  => false,
                'chat_key' => false,
                'embed_key'=> false,
            ];
        }

        $settings = new Settings();
        $articles = (new ArticleRepository())->publishedArticles();
        $counts   = (new VectorStore())->counts();

        $chat    = $settings->chatConfig();
        $embed   = $settings->embeddingConfig();

        return [
            'articles'  => count($articles),
            'vectors'   => (int) ($counts['ready'] ?? 0),
            'enabled'   => $settings->chatEnabled(),
            'chat_key'  => trim((string) ($chat['api_key'] ?? '')) !== '',
            'embed_key' => trim((string) ($embed['api_key'] ?? '')) !== '',
        ];
    }
}
