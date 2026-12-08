<?php
/**
 * Design Cart AI Chat — com_dcmagic offer pages as a chat source.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Integrations\Dcmagic;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/**
 * Reads the offer page content stored by com_dcmagic (section `offers`).
 * The integration is enabled only when the component is installed/enabled.
 */
final class DcmagicOffers
{
    private object $db;

    private ?array $config = null;

    private ?string $modified = null;

    private ?array $offers = null;

    private ?array $pricing = null;

    public function __construct(?object $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get('DatabaseDriver');
    }

    public function isAvailable(): bool
    {
        if (!ComponentHelper::isEnabled('com_dcmagic')) {
            return false;
        }

        try {
            $query = 'SHOW TABLES LIKE ' . $this->db->quote($this->db->getPrefix() . 'dcmagic_config');
            $this->db->setQuery($query);

            return (bool) $this->db->loadResult();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<string, array{key:string,title:string,group:string,document:string,url:string,edit_url:string,image:string,modified:string,lang:string}>
     */
    public function all(): array
    {
        if ($this->offers !== null) {
            return $this->offers;
        }

        $this->offers = [];

        if (!$this->isAvailable()) {
            return $this->offers;
        }

        $config = $this->config();
        $pages  = [];

        if (!empty($config['pages']) && is_array($config['pages'])) {
            foreach ($config['pages'] as $page) {
                if (is_array($page) && !empty($page['key'])) {
                    $pages[(string) $page['key']] = $page;
                }
            }
        }

        foreach ($config as $key => $offer) {
            if (!is_array($offer) || in_array($key, ['enabled', 'pages'], true)) {
                continue;
            }

            if (isset($offer['enabled']) && (int) $offer['enabled'] !== 1) {
                continue;
            }

            $title = '';

            if (!empty($offer['hero']['title'])) {
                $title = (string) $offer['hero']['title'];
            } elseif (!empty($pages[$key]['title'])) {
                $title = (string) $pages[$key]['title'];
            } else {
                $title = ucfirst(str_replace('-', ' ', (string) $key));
            }

            $group = !empty($pages[$key]['group']) ? (string) $pages[$key]['group'] : '';

            $this->offers[(string) $key] = [
                'key'       => (string) $key,
                'title'     => $title,
                'group'     => $group,
                'document'  => $this->document($offer, (string) $key),
                'url'       => $this->url((string) $key, (int) ($offer['menu_item'] ?? 0)),
                'edit_url'  => $this->editUrl((string) $key),
                'image'     => $this->imageUrl($offer, (string) $key),
                'modified'  => $this->modified(),
                'lang'      => '*',
            ];
        }

        return $this->offers;
    }

    public function get(string $key): ?array
    {
        $offers = $this->all();

        return $offers[$key] ?? null;
    }

    public function modified(): string
    {
        if ($this->modified !== null) {
            return $this->modified;
        }

        $this->config();

        return (string) ($this->modified ?? '');
    }

    private function config(): array
    {
        if ($this->config !== null) {
            return $this->config;
        }

        $this->config = [];

        try {
            $query = $this->db->getQuery(true)
                ->select(['params', 'modified'])
                ->from($this->db->quoteName('#__dcmagic_config'))
                ->where($this->db->quoteName('section') . ' = ' . $this->db->quote('offers'));

            $this->db->setQuery($query, 0, 1);
            $row = $this->db->loadObject();

            if ($row) {
                $decoded = json_decode((string) $row->params, true);
                $this->config = is_array($decoded) ? $decoded : [];
                $this->modified = (string) ($row->modified ?? '');
            }
        } catch (\Throwable $e) {
            $this->config = [];
        }

        return $this->config;
    }

    private function document(array $offer, string $key = ''): string
    {
        $parts = [];
        $pricing = $this->pricingDocument($key, $offer);

        if ($pricing !== '') {
            $parts[] = $pricing;
        }

        // The price block is already included in a consolidated form above.
        unset($offer['price']);
        $this->flatten($offer, $parts);
        $parts = array_values(array_unique(array_filter(array_map('trim', $parts))));

        return implode("\n", $parts);
    }

    private function pricingDocument(string $key, array $offer): string
    {
        $pricing = $this->pricingConfig();
        $platform = null;
        $prices   = null;

        foreach ((array) ($pricing['platforms'] ?? []) as $item) {
            if (is_array($item) && strtolower((string) ($item['id'] ?? '')) === strtolower($key)) {
                $platform = $item;
                break;
            }
        }

        foreach ((array) ($pricing['prices'] ?? []) as $priceKey => $item) {
            if (!is_array($item)) {
                continue;
            }

            if (strtolower((string) $priceKey) === strtolower($key)
                || ($platform && strtolower((string) ($platform['label'] ?? '')) === strtolower((string) $priceKey))) {
                $prices = $item;
                break;
            }
        }

        $offerPrice = is_array($offer['price'] ?? null) ? $offer['price'] : [];
        $lines      = [];

        if (!empty($offerPrice['title'])) {
            $lines[] = 'CENNIK: ' . (string) $offerPrice['title'];
        } else {
            $lines[] = 'CENNIK';
        }

        if (!empty($offerPrice['text'])) {
            $lines[] = (string) $offerPrice['text'];
        }

        $base = null;

        if (isset($prices['base_price']) && is_numeric($prices['base_price'])) {
            $base = (float) $prices['base_price'];
        } elseif ($platform && isset($platform['base_price']) && is_numeric($platform['base_price'])) {
            $base = (float) $platform['base_price'];
        } elseif (!empty($offerPrice['amount'])) {
            $lines[] = 'Cena bazowa: ' . trim((string) $offerPrice['amount'] . ' ' . (string) ($offerPrice['amount_note'] ?? ''));
        }

        if ($base !== null) {
            $lines[] = 'Cena bazowa: ' . $this->money($base) . (!empty($offerPrice['amount_note']) ? ' ' . (string) $offerPrice['amount_note'] : '');
        }

        if (!empty($platform['included_features']) && is_array($platform['included_features'])) {
            $lines[] = 'W cenie bazowej: ' . implode(', ', array_map('strval', $platform['included_features'])) . '.';
        }

        $categoryTitles = [];
        foreach ((array) ($pricing['categories'] ?? []) as $category) {
            if (is_array($category) && !empty($category['id'])) {
                $categoryTitles[(string) $category['id']] = (string) ($category['title'] ?? $category['id']);
            }
        }

        $optionMeta = [];
        foreach ((array) ($pricing['options'] ?? []) as $option) {
            if (is_array($option) && !empty($option['id'])) {
                $optionMeta[(string) $option['id']] = $option;
            }
        }

        $paidByCategory = [];

        foreach ((array) ($prices['options'] ?? []) as $optionId => $optionPrice) {
            if (!is_array($optionPrice) || !empty($optionPrice['included'])) {
                continue;
            }

            if (!isset($optionPrice['price']) || !is_numeric($optionPrice['price']) || (float) $optionPrice['price'] <= 0) {
                continue;
            }

            $meta     = $optionMeta[(string) $optionId] ?? [];
            $label    = (string) ($meta['label'] ?? $optionId);
            $category = (string) ($meta['category_id'] ?? '');
            $group    = $categoryTitles[$category] ?? 'Dodatkowe opcje';
            $paidByCategory[$group][] = $label . ' – ' . $this->money((float) $optionPrice['price']) . ' zł';
        }

        if ($paidByCategory !== []) {
            $lines[] = 'Dodatkowo płatne opcje (ceny w zł):';

            foreach ($paidByCategory as $group => $items) {
                $lines[] = '- ' . $group . ': ' . implode('; ', $items) . '.';
            }
        }

        if (!empty($offerPrice['notes']) && is_array($offerPrice['notes'])) {
            foreach ($offerPrice['notes'] as $note) {
                $note = trim((string) $note);

                if ($note !== '') {
                    $lines[] = 'Uwaga cenowa: ' . $note;
                }
            }
        }

        // Price-related FAQ answers are useful for cost questions.
        $faqItems = $offer['faq']['items'] ?? [];

        if (is_array($faqItems)) {
            foreach ($faqItems as $faq) {
                if (!is_array($faq)) {
                    continue;
                }

                $question = trim((string) ($faq['q'] ?? ''));
                $answer   = trim((string) ($faq['a'] ?? ''));

                if ($question === '' || $answer === '') {
                    continue;
                }

                if (preg_match('/(cena|cenie|koszt|płatn|abonament|faktur|budżet)/iu', $question . ' ' . $answer)) {
                    $lines[] = 'FAQ: ' . $question . ' ' . $answer;
                }
            }
        }

        return implode("\n", $lines);
    }

    private function pricingConfig(): array
    {
        if ($this->pricing !== null) {
            return $this->pricing;
        }

        $this->pricing = [
            'categories' => [],
            'options'    => [],
            'platforms'  => [],
            'prices'     => [],
        ];

        try {
            $query = $this->db->getQuery(true)
                ->select(['section', 'params'])
                ->from($this->db->quoteName('#__dcmagic_config'))
                ->whereIn($this->db->quoteName('section'), [
                    'pricing_categories', 'pricing_options', 'pricing_platforms', 'pricing_prices',
                ]);

            $this->db->setQuery($query);

            foreach ((array) $this->db->loadObjectList() as $row) {
                $decoded = json_decode((string) $row->params, true);

                if (!is_array($decoded)) {
                    continue;
                }

                $map = [
                    'pricing_categories' => 'categories',
                    'pricing_options'    => 'options',
                    'pricing_platforms'  => 'platforms',
                    'pricing_prices'     => 'prices',
                ];

                if (isset($map[$row->section])) {
                    $this->pricing[$map[$row->section]] = $decoded;
                }
            }
        } catch (\Throwable $e) {
            // Pricing table is optional.
        }

        return $this->pricing;
    }

    private function money(float $value): string
    {
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;

        return number_format($value, $decimals, ',', ' ');
    }

    private function flatten(mixed $value, array &$parts, string $key = ''): void
    {
        if (is_array($value)) {
            foreach ($value as $childKey => $childValue) {
                $this->flatten($childValue, $parts, is_string($childKey) ? $childKey : $key);
            }

            return;
        }

        if (!is_string($value)) {
            return;
        }

        if ($key !== '' && preg_match('/^(image|img|icon|url|href|anchor|menu_item|calc_class|class|color|background|status|key|group)$/i', $key)) {
            return;
        }

        $text = strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = trim($text);

        if ($text === '' || strlen($text) < 2) {
            return;
        }

        if (preg_match('#^(https?://|mailto:|tel:|/|#|images/|local-images/|data:)#i', $text)) {
            return;
        }

        if (preg_match('/\.(jpg|jpeg|png|webp|gif|svg|pdf|zip)$/i', $text)) {
            return;
        }

        $parts[] = $text;
    }

    private function imageUrl(array $offer, string $key): string
    {
        $image = $this->findImage($offer);

        if ($image === '') {
            return '';
        }

        $image = preg_replace('/#joomlaImage:.*$/i', '', $image) ?? $image;
        $image = preg_replace('#^#joomlaImage://local-images/#i', 'images/', $image) ?? $image;
        $image = preg_replace('#^local-images/#i', 'images/', $image) ?? $image;

        if ($image === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $image) || str_starts_with($image, '//')) {
            return $image;
        }

        if (str_starts_with($image, '/')) {
            return rtrim(Uri::root(), '/') . $image;
        }

        return rtrim(Uri::root(), '/') . '/' . ltrim($image, '/');
    }

    private function findImage(mixed $value): string
    {
        if (is_array($value)) {
            // Prefer the hero image, then any image key.
            if (!empty($value['image']) && is_string($value['image'])) {
                return $value['image'];
            }

            foreach ($value as $child) {
                $found = $this->findImage($child);

                if ($found !== '') {
                    return $found;
                }
            }

            return '';
        }

        return '';
    }

    private function url(string $key, int $menuItem = 0): string
    {
        if ($menuItem > 0) {
            try {
                return (string) Route::_('index.php?Itemid=' . $menuItem, false);
            } catch (\Throwable $e) {
                // Fall through to a direct component URL.
            }
        }

        try {
            return (string) Route::_('index.php?option=com_dcmagic&view=offer&page=' . rawurlencode($key), false);
        } catch (\Throwable $e) {
            return rtrim(Uri::root(), '/') . '/index.php?option=com_dcmagic&view=offer&page=' . rawurlencode($key);
        }
    }

    private function editUrl(string $key): string
    {
        try {
            return (string) Route::_('index.php?option=com_dcmagic&view=offers&page=' . rawurlencode($key), false);
        } catch (\Throwable $e) {
            return 'index.php?option=com_dcmagic&view=offers&page=' . rawurlencode($key);
        }
    }
}
