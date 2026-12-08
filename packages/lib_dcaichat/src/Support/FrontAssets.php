<?php
/**
 * Design Cart AI Chat — shared front-end assets.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Support;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

final class FrontAssets
{
    public static function register(): void
    {
        try {
            $doc = Factory::getApplication()->getDocument();

            if ($doc->getType() !== 'html') {
                return;
            }

            $wa   = $doc->getWebAssetManager();
            $root = JPATH_ROOT . '/media/com_dcaichat';

            $wa->registerAndUseStyle(
                'com_dcaichat.chat',
                'media/com_dcaichat/css/chat.css',
                [],
                ['version' => '1.0.0.' . (string) @filemtime($root . '/css/chat.css')]
            );

            $wa->registerAndUseScript(
                'com_dcaichat.chat',
                'media/com_dcaichat/js/chat.js',
                [],
                ['defer' => true, 'version' => '1.0.0.' . (string) @filemtime($root . '/js/chat.js')]
            );
        } catch (\Throwable $e) {
            // Assets must never take the page down.
        }
    }
}
