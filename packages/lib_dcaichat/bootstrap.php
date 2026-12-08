<?php
/**
 * Design Cart AI Chat — shared library bootstrap.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

if (!class_exists(\DesignCart\Library\Dcaichat\Settings\Settings::class)) {
    \JLoader::registerNamespace(
        'DesignCart\\Library\\Dcaichat',
        __DIR__ . '/src',
        false,
        false
    );
}

if (!function_exists('dcaichat_library')) {
    /**
     * Boot the shared library and return true when it is available.
     */
    function dcaichat_library(): bool
    {
        return class_exists(\DesignCart\Library\Dcaichat\Settings\Settings::class);
    }
}
