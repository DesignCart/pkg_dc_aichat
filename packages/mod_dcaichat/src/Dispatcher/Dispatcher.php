<?php
/**
 * Design Cart AI Chat — module dispatcher.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Module\Dcaichat\Site\Dispatcher;

\defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Chat\WidgetConfig;
use DesignCart\Library\Dcaichat\Support\FrontAssets;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;

class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        $bootstrap = JPATH_LIBRARIES . '/dcaichat/bootstrap.php';

        if (!is_file($bootstrap)) {
            $data['dcaichat_error'] = true;

            return $data;
        }

        require_once $bootstrap;

        if (!function_exists('dcaichat_library') || !dcaichat_library()) {
            $data['dcaichat_error'] = true;

            return $data;
        }

        $builder = new WidgetConfig();
        $config  = $builder->build($data['params'], 'module');

        FrontAssets::register();

        $data['config']       = $config;
        $data['cssVariables'] = $builder->cssVariables($config);
        $data['dcaichat_error'] = false;

        return $data;
    }
}
