<?php
/**
 * Design Cart AI Chat — per-language contact page for the "no answer" fallback.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Integrations\Contact;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Settings\Settings;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Resolves the configured contact page (menu item) for the current language and
 * extracts contact details from com_contact or com_dcmagic when possible.
 */
final class ContactPage
{
    private object $db;

    private Settings $settings;

    public function __construct(?object $db = null, ?Settings $settings = null)
    {
        $this->db       = $db ?? Factory::getContainer()->get('DatabaseDriver');
        $this->settings = $settings ?? new Settings();
        $this->loadLanguage();
    }

    /**
     * @return array{title:string,url:string,source_title:string,details:array<int,array{label:string,value:string,href:string}>}|null
     */
    public function forLanguage(string $language = ''): ?array
    {
        $id = $this->menuId($language);

        if ($id > 0) {
            $item = $this->menuItem($id);

            if ($item) {
                return [
                    'title'        => (string) $item->title,
                    'url'          => (string) Route::_('index.php?Itemid=' . $id, false),
                    'source_title' => Text::_('LIB_DCAICHAT_CONTACT_SOURCE'),
                    'details'      => $this->details((string) $item->link),
                ];
            }
        }

        // Backward compatibility with the old single contact URL setting.
        $legacy = trim((string) $this->settings->get('contact_url', ''));

        if ($legacy === '') {
            return null;
        }

        return [
            'title'        => (string) $this->settings->get('contact_label', Text::_('LIB_DCAICHAT_CONTACT_SOURCE')),
            'url'          => (string) Route::_($legacy, false),
            'source_title' => Text::_('LIB_DCAICHAT_CONTACT_SOURCE'),
            'details'      => [],
        ];
    }

    private function menuId(string $language): int
    {
        $pages = (array) $this->settings->get('contact_pages', []);
        $language = trim($language);

        foreach ([$language, '*'] as $key) {
            if ($key !== '' && !empty($pages[$key])) {
                return (int) $pages[$key];
            }
        }

        return 0;
    }

    private function menuItem(int $id): ?object
    {
        try {
            $query = $this->db->getQuery(true)
                ->select(['id', 'title', 'link', 'language'])
                ->from($this->db->quoteName('#__menu'))
                ->where($this->db->quoteName('id') . ' = ' . $id)
                ->where($this->db->quoteName('client_id') . ' = 0')
                ->where($this->db->quoteName('published') . ' = 1');

            $this->db->setQuery($query);
            $row = $this->db->loadObject();
        } catch (\Throwable $e) {
            return null;
        }

        return is_object($row) ? $row : null;
    }

    private function details(string $link): array
    {
        $query = [];
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        $option = (string) ($query['option'] ?? '');
        $view   = (string) ($query['view'] ?? '');

        if ($option === 'com_contact' && $view === 'contact') {
            return $this->contactDetails((int) ($query['id'] ?? 0));
        }

        if ($option === 'com_dcmagic' && $view === 'contact') {
            return $this->dcmagicDetails();
        }

        return [];
    }

    private function contactDetails(int $id): array
    {
        if ($id < 1) {
            return [];
        }

        try {
            $query = $this->db->getQuery(true)
                ->select(['name', 'email_to', 'phone', 'mobile', 'address', 'suburb', 'state', 'postcode', 'country', 'web'])
                ->from($this->db->quoteName('#__contact_details'))
                ->where($this->db->quoteName('id') . ' = ' . $id)
                ->where($this->db->quoteName('published') . ' = 1');

            $this->db->setQuery($query);
            $row = $this->db->loadObject();
        } catch (\Throwable $e) {
            return [];
        }

        if (!is_object($row)) {
            return [];
        }

        $details = [];
        $this->add($details, 'LIB_DCAICHAT_CONTACT_NAME', (string) $row->name);
        $this->add($details, 'LIB_DCAICHAT_CONTACT_EMAIL', (string) $row->email_to, 'mailto:');
        $this->add($details, 'LIB_DCAICHAT_CONTACT_PHONE', (string) $row->phone, 'tel:');
        $this->add($details, 'LIB_DCAICHAT_CONTACT_MOBILE', (string) $row->mobile, 'tel:');

        $address = implode(', ', array_filter([
            trim((string) $row->address),
            trim((string) $row->suburb),
            trim((string) $row->state),
            trim((string) $row->postcode),
            trim((string) $row->country),
        ]));

        $this->add($details, 'LIB_DCAICHAT_CONTACT_ADDRESS', $address);
        $this->add($details, 'LIB_DCAICHAT_CONTACT_WEB', (string) $row->web, '');

        return $details;
    }

    private function dcmagicDetails(): array
    {
        try {
            $query = $this->db->getQuery(true)
                ->select('params')
                ->from($this->db->quoteName('#__dcmagic_config'))
                ->where($this->db->quoteName('section') . ' = ' . $this->db->quote('footer'));

            $this->db->setQuery($query, 0, 1);
            $row = $this->db->loadObject();
        } catch (\Throwable $e) {
            return [];
        }

        if (!is_object($row)) {
            return [];
        }

        $data = json_decode((string) $row->params, true);

        if (!is_array($data)) {
            return [];
        }

        $details = [];
        $this->add($details, 'LIB_DCAICHAT_CONTACT_NAME', (string) ($data['contact_name'] ?? ''));
        $this->add($details, 'LIB_DCAICHAT_CONTACT_EMAIL', (string) ($data['contact_email'] ?? ''), 'mailto:');
        $this->add($details, 'LIB_DCAICHAT_CONTACT_PHONE', (string) ($data['contact_phone'] ?? ''), 'tel:');
        $this->add($details, 'LIB_DCAICHAT_CONTACT_PHONE', (string) ($data['contact_phone_2'] ?? ''), 'tel:');
        $this->add($details, 'LIB_DCAICHAT_CONTACT_ADDRESS', (string) ($data['contact_address'] ?? ''));

        $hours = trim((string) ($data['contact_hours'] ?? ''));
        $hoursValue = trim((string) ($data['contact_hours_value'] ?? ''));
        $hours = trim($hours . ($hours !== '' && $hoursValue !== '' ? ': ' : '') . $hoursValue);

        $this->add($details, 'LIB_DCAICHAT_CONTACT_HOURS', $hours);

        return $details;
    }

    private function add(array &$details, string $labelKey, string $value, string $hrefPrefix = ''): void
    {
        $value = trim($value);

        if ($value === '') {
            return;
        }

        $details[] = [
            'label' => Text::_($labelKey),
            'value' => $value,
            'href'  => $hrefPrefix !== '' ? $hrefPrefix . $value : '',
        ];
    }

    private function loadLanguage(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;

        try {
            Factory::getLanguage()->load('lib_dcaichat', JPATH_SITE);
        } catch (\Throwable $e) {
            // Labels fall back to their keys; the page still works.
        }
    }
}
