<?php
/**
 * Design Cart AI Chat — dashboard view.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\View\Dashboard;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected array $stats = [];

    public function display($tpl = null)
    {
        DcaichatHelper::boot();
        DcaichatHelper::loadAdminAssets();

        $model       = $this->getModel();
        $this->stats = $model->getStats();

        $this->getDocument()->setTitle(Text::_('COM_DCAICHAT_DASHBOARD'));
        ToolbarHelper::title(Text::_('COM_DCAICHAT_DASHBOARD'), 'comments');

        return parent::display($tpl);
    }
}
