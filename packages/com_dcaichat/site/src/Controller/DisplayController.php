<?php
/**
 * Design Cart AI Chat — site display controller fallback.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $this->app->redirect(Route::_('index.php', false), 303);

        return $this;
    }
}
