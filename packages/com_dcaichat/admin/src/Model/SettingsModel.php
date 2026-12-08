<?php
/**
 * Design Cart AI Chat — settings form model.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Component\Dcaichat\Administrator\Model;

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\FormModel;

class SettingsModel extends FormModel
{
    public function getForm($data = [], $loadData = true)
    {
        Form::addFormPath(JPATH_ADMINISTRATOR . '/components/com_dcaichat');

        $form = Form::getInstance(
            'com_dcaichat.settings',
            'config',
            ['control' => 'jform', 'load_data' => false],
            true,
            '/config'
        );

        $form->bind(['params' => $this->getParams()]);

        return $form;
    }

    public function getParams(): array
    {
        try {
            return (array) ComponentHelper::getParams('com_dcaichat')->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getProviders(): array
    {
        if (!DcaichatHelper::boot()) {
            return [];
        }

        return \DesignCart\Library\Dcaichat\Settings\AiDefaults::providers();
    }

    public function getEmbeddingProviders(): array
    {
        if (!DcaichatHelper::boot()) {
            return [];
        }

        return \DesignCart\Library\Dcaichat\Settings\AiDefaults::embeddingProviders();
    }

    /**
     * Languages available for per-language contact page settings.
     *
     * @return array<int, array{code:string,title:string}>
     */
    public function getSiteLanguages(): array
    {
        $languages = [
            ['code' => '*', 'title' => Text::_('COM_DCAICHAT_LANG_ALL')],
        ];

        $seen = ['*' => true];

        try {
            $db = $this->getDatabase();
            $query = $db->getQuery(true)
                ->select(['lang_code', 'title'])
                ->from($db->quoteName('#__languages'))
                ->order($db->quoteName('lang_code') . ' ASC');

            $db->setQuery($query);

            foreach ((array) $db->loadObjectList() as $row) {
                $code = trim((string) $row->lang_code);

                if ($code === '' || isset($seen[$code])) {
                    continue;
                }

                $seen[$code] = true;
                $languages[] = ['code' => $code, 'title' => (string) $row->title];
            }
        } catch (\Throwable $e) {
            // The all-languages option is always present.
        }

        // The site default may be missing from #__languages on single-language sites.
        try {
            $default = (string) Factory::getConfig()->get('language');

            if ($default !== '' && !isset($seen[$default])) {
                $languages[] = ['code' => $default, 'title' => $default];
            }
        } catch (\Throwable $e) {
            // Ignore.
        }

        return $languages;
    }

    /**
     * Published site menu items that look like contact pages.
     *
     * @return object[]
     */
    public function getContactMenuItems(): array
    {
        try {
            $db = $this->getDatabase();
            $query = $db->getQuery(true)
                ->select(['id', 'title', 'language', 'link'])
                ->from($db->quoteName('#__menu'))
                ->where($db->quoteName('client_id') . ' = 0')
                ->where($db->quoteName('published') . ' = 1')
                ->where(
                    '(' . $db->quoteName('link') . ' LIKE ' . $db->quote('%contact%')
                    . ' OR ' . $db->quoteName('link') . ' LIKE ' . $db->quote('%kontakt%')
                    . ' OR ' . $db->quoteName('title') . ' LIKE ' . $db->quote('%kontakt%')
                    . ' OR ' . $db->quoteName('title') . ' LIKE ' . $db->quote('%contact%') . ')'
                )
                ->order($db->quoteName('language') . ' ASC, ' . $db->quoteName('title') . ' ASC');

            $db->setQuery($query);

            return (array) $db->loadObjectList();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function saveParams(array $params): bool
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote(json_encode($params, JSON_UNESCAPED_UNICODE)))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_dcaichat'));

        $db->setQuery($query)->execute();

        return true;
    }
}
