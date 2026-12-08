<?php
/**
 * Design Cart AI Chat — settings view.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\View\Settings;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $form;

    protected array $providers = [];

    protected array $embeddingProviders = [];

    protected array $params = [];

    protected array $contactLanguages = [];

    protected array $contactMenuItems = [];

    protected array $contactPages = [];

    public function display($tpl = null)
    {
        DcaichatHelper::boot();
        DcaichatHelper::loadAdminAssets();
        DcaichatHelper::loadSettingsAssets();

        $model                    = $this->getModel();
        $this->form               = $model->getForm();
        $this->providers          = $model->getProviders();
        $this->embeddingProviders = $model->getEmbeddingProviders();
        $this->params             = $model->getParams();
        $this->contactLanguages   = $model->getSiteLanguages();
        $this->contactMenuItems   = $model->getContactMenuItems();
        $this->contactPages       = is_array($this->params['contact_pages'] ?? null) ? $this->params['contact_pages'] : [];

        $this->getDocument()->setTitle(Text::_('COM_DCAICHAT_SETTINGS'));
        ToolbarHelper::title(Text::_('COM_DCAICHAT_SETTINGS'), 'options');

        return parent::display($tpl);
    }
}
