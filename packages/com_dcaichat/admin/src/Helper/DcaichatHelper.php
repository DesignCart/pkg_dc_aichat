<?php
/**
 * Design Cart AI Chat — administrator helper (library boot + assets).
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

final class DcaichatHelper
{
    public static function boot(): bool
    {
        $bootstrap = JPATH_LIBRARIES . '/dcaichat/bootstrap.php';

        if (!is_file($bootstrap)) {
            return false;
        }

        require_once $bootstrap;

        return function_exists('dcaichat_library') && dcaichat_library();
    }

    public static function loadAdminAssets(): void
    {
        foreach ([
            'COM_DCAICHAT_JS_VECTOR_FAIL',
            'COM_DCAICHAT_JS_VECTOR_OK',
            'COM_DCAICHAT_JS_NETWORK_ERROR',
            'COM_DCAICHAT_JS_SELECT_ITEM',
            'COM_DCAICHAT_JS_QUEUED',
            'COM_DCAICHAT_JS_REMAINING',
            'COM_DCAICHAT_JS_TESTING',
            'COM_DCAICHAT_ERROR_SAVE',
            'COM_DCAICHAT_SAVE_SUCCESS',
        ] as $key) {
            Text::script($key);
        }

        $doc = Factory::getApplication()->getDocument();
        $wa  = $doc->getWebAssetManager();

        $version = static function (string $relative): array {
            $path = JPATH_ROOT . '/media/com_dcaichat/' . $relative;

            return ['version' => '1.0.0.' . (string) @filemtime($path)];
        };

        $wa->registerAndUseStyle(
            'com_dcaichat.fa',
            'media/com_dcaichat/admin/vendor/font-awesome/font-awesome.min.css',
            [],
            $version('admin/vendor/font-awesome/font-awesome.min.css')
        );
        $wa->registerAndUseStyle(
            'com_dcaichat.dc',
            'media/com_dcaichat/admin/css/dc-interface.css',
            [],
            $version('admin/css/dc-interface.css'),
            ['com_dcaichat.fa']
        );
        $wa->registerAndUseStyle(
            'com_dcaichat.admin',
            'media/com_dcaichat/admin/css/admin.css',
            [],
            $version('admin/css/admin.css'),
            ['com_dcaichat.dc']
        );
        $wa->registerAndUseScript(
            'com_dcaichat.admin',
            'media/com_dcaichat/admin/js/dc-interface.js',
            [],
            ['defer' => true] + $version('admin/js/dc-interface.js')
        );
    }

    public static function loadSettingsAssets(): void
    {
        $doc = Factory::getApplication()->getDocument();
        $wa  = $doc->getWebAssetManager();
        $path = JPATH_ROOT . '/media/com_dcaichat/admin/js/settings.js';

        $wa->registerAndUseScript(
            'com_dcaichat.settings',
            'media/com_dcaichat/admin/js/settings.js',
            [],
            ['defer' => true, 'version' => '1.0.0.' . (string) @filemtime($path)],
            ['com_dcaichat.admin']
        );
    }

    public static function loadArticlesAssets(): void
    {
        $doc = Factory::getApplication()->getDocument();
        $wa  = $doc->getWebAssetManager();
        $path = JPATH_ROOT . '/media/com_dcaichat/admin/js/articles.js';

        $wa->registerAndUseScript(
            'com_dcaichat.articles',
            'media/com_dcaichat/admin/js/articles.js',
            [],
            ['defer' => true, 'version' => '1.0.0.' . (string) @filemtime($path)],
            ['com_dcaichat.admin']
        );
    }

    public static function dashboardUrl(): string
    {
        return Route::_('index.php?option=com_dcaichat&view=dashboard', false);
    }

    public static function articlesUrl(): string
    {
        return Route::_('index.php?option=com_dcaichat&view=articles', false);
    }

    public static function settingsUrl(): string
    {
        return Route::_('index.php?option=com_dcaichat&view=settings', false);
    }

    public static function nativeOptionsUrl(): string
    {
        return Route::_('index.php?option=com_config&view=component&component=com_dcaichat', false);
    }

    public static function vectorizeUrl(): string
    {
        return Route::_('index.php?option=com_dcaichat&task=vector.vectorize&format=json', false);
    }
}
