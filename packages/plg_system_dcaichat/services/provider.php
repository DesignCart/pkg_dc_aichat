<?php
/**
 * Design Cart AI Chat — system plugin service provider.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use DesignCart\Plugin\System\Dcaichat\Extension\Dcaichat;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(Dcaichat::class, static function (Container $container): Dcaichat {
                $plugin = new Dcaichat((array) PluginHelper::getPlugin('system', 'dcaichat'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            })
        );
    }
};
