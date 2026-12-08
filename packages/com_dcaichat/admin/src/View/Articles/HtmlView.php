<?php
/**
 * Design Cart AI Chat — article list view.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\View\Articles;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected array $items = [];

    protected array $stats = [];

    protected array $categories = [];

    protected int $activeCategory = 0;

    public function display($tpl = null)
    {
        DcaichatHelper::boot();
        DcaichatHelper::loadAdminAssets();
        DcaichatHelper::loadArticlesAssets();

        $model       = $this->getModel();
        $this->items = $model->getItems();
        $this->stats = $model->getStats();
        $this->categories = $model->getCategories();
        $this->activeCategory = $model->getActiveCategory();

        $this->getDocument()->setTitle(Text::_('COM_DCAICHAT_ARTICLES'));
        ToolbarHelper::title(Text::_('COM_DCAICHAT_ARTICLES'), 'stack');

        return parent::display($tpl);
    }
}
