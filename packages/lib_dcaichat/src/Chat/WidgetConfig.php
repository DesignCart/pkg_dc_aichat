<?php
/**
 * Design Cart AI Chat — normalises widget style and behaviour settings.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Integrations\Contact\ContactPage;
use DesignCart\Library\Dcaichat\Settings\Settings;
use DesignCart\Library\Dcaichat\Support\Color;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/**
 * Maps raw module/plugin params (prefixed `dcaichat_`) to a render-ready
 * configuration used by both the module (inline chat) and the plugin (popup).
 */
final class WidgetConfig
{
    /**
     * @param object|array $params Module params / Registry or a plain array.
     * @param string       $variant `module` or `plugin`.
     */
    public function build(object|array $params, string $variant = 'module'): array
    {
        $this->loadLanguage();

        $get = static function (string $key, mixed $default = null) use ($params): mixed {
            if (is_object($params) && method_exists($params, 'get')) {
                return $params->get($key, $default);
            }

            $array = (array) $params;

            return $array[$key] ?? $default;
        };

        $settings = new Settings();

        $style = [
            'chat_bg'        => Color::normalise((string) $get('chat_bg', '#ffffff'), '#ffffff'),
            'chat_text'      => Color::normalise((string) $get('chat_text', '#1f2937'), '#1f2937'),
            'question_bg'    => Color::normalise((string) $get('question_bg', '#1f2937'), '#1f2937'),
            'question_text'  => Color::normalise((string) $get('question_text', '#ffffff'), '#ffffff'),
            'answer_bg'      => Color::normalise((string) $get('answer_bg', '#f1f5f9'), '#f1f5f9'),
            'answer_text'    => Color::normalise((string) $get('answer_text', '#1f2937'), '#1f2937'),
            'button_bg'      => Color::normalise((string) $get('button_bg', '#0d6b5c'), '#0d6b5c'),
            'button_text'    => Color::normalise((string) $get('button_text', '#ffffff'), '#ffffff'),
            'accent'         => Color::normalise((string) $get('accent', '#1fa28c'), '#1fa28c'),
            'radius'         => max(0, min(40, (int) $get('radius', 14))),
            'start_title'    => Color::normalise((string) $get('start_title_color', '#1f2937'), '#1f2937'),
            'start_text'     => Color::normalise((string) $get('start_text_color', '#6b7280'), '#6b7280'),
            'start_auto'     => (int) $get('start_auto_contrast', 1) === 1,
        ];

        $behaviour = [
            'mode'            => in_array($get('mode', 'module'), ['module', 'popup'], true) ? (string) $get('mode', 'module') : 'module',
            'title'           => trim((string) $get('title', Text::_('LIB_DCAICHAT_WIDGET_DEFAULT_TITLE'))),
            'subtitle'        => trim((string) $get('subtitle', Text::_('LIB_DCAICHAT_WIDGET_DEFAULT_SUBTITLE'))),
            'welcome'         => trim((string) $get('welcome', Text::_('LIB_DCAICHAT_WIDGET_DEFAULT_WELCOME'))),
            'placeholder'     => trim((string) $get('placeholder', Text::_('LIB_DCAICHAT_WIDGET_DEFAULT_PLACEHOLDER'))),
            'button_label'    => trim((string) $get('button_label', Text::_('LIB_DCAICHAT_WIDGET_DEFAULT_BUTTON'))),
            'position'        => in_array($get('position', 'right'), ['left', 'right'], true) ? (string) $get('position', 'right') : 'right',
            'show_sources'    => (int) $get('show_sources', 1) ? 1 : 0,
            'intro_suggestions' => $this->splitLines((string) $get('suggestions', '')),
        ];

        $config = [
            'variant'  => $variant,
            'uid'      => 'dcaichat-' . substr(md5(uniqid((string) mt_rand(), true)), 0, 8),
            'style'    => $style,
            'behaviour'=> $behaviour,
            'ai'       => $this->aiPayload($settings, $style, $behaviour, $variant),
        ];

        return $config;
    }

    private function loadLanguage(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;

        try {
            $lang = \Joomla\CMS\Factory::getLanguage();
            $lang->load('lib_dcaichat', JPATH_SITE);
        } catch (\Throwable $e) {
            // Defaults in the template remain in place.
        }
    }

    private function splitLines(string $raw): array
    {
        $out = [];

        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);

            if ($line !== '' && !in_array($line, $out, true)) {
                $out[] = $line;
            }

            if (count($out) >= 8) {
                break;
            }
        }

        return $out;
    }

    private function aiPayload(Settings $settings, array $style, array $behaviour, string $variant): array
    {
        $endpoint = '';

        if ($settings->chatEnabled()) {
            $endpoint = Route::_('index.php?option=com_dcaichat&task=ask.ask&format=json', false);
        }

        $language = $this->languageTag();
        $contact  = (new ContactPage(null, $settings))->forLanguage($language);

        return [
            'enabled'       => $settings->chatEnabled(),
            'endpoint'      => $endpoint,
            'token_endpoint'=> $settings->chatEnabled()
                ? Route::_('index.php?option=com_dcaichat&task=ask.token&format=json', false)
                : '',
            'token'         => $this->csrfToken(),
            'lang'          => $language,
            'top'           => (int) $settings->get('top', 3),
            'score'         => (int) $settings->get('min_score', 35),
            'rate'          => (int) $settings->get('rate_limit', 5),
            'start_auto_contrast' => !empty($style['start_auto']),
            'showSources'   => !empty($behaviour['show_sources']) && (int) $settings->get('show_sources', 1),
            'unknown'       => (string) $settings->get('unknown_text', ''),
            'storage_key'   => 'dcaichat:' . md5((string) Uri::root() . '|' . $variant . '|' . $language),
            'contact'       => (string) ($contact['url'] ?? $this->contactUrl($settings)),
            'contact_label' => (string) ($contact['title'] ?? $settings->get('contact_label', '')),
            'contact_details' => (array) ($contact['details'] ?? []),
            'i18n'          => [
                'loading'      => Text::_('LIB_DCAICHAT_WIDGET_LOADING'),
                'error'        => Text::_('LIB_DCAICHAT_WIDGET_ERROR'),
                'busy'         => Text::_('LIB_DCAICHAT_WIDGET_BUSY'),
                'unavailable'  => Text::_('LIB_DCAICHAT_WIDGET_UNAVAILABLE'),
                'session'      => Text::_('LIB_DCAICHAT_WIDGET_SESSION'),
                'sources'      => Text::_('LIB_DCAICHAT_WIDGET_SOURCES'),
                'send'         => Text::_('LIB_DCAICHAT_WIDGET_SEND'),
                'close'        => Text::_('LIB_DCAICHAT_WIDGET_CLOSE'),
                'open'         => Text::_('LIB_DCAICHAT_WIDGET_OPEN'),
                'contact_details' => Text::_('LIB_DCAICHAT_CONTACT_DETAILS'),
                'new_chat'        => Text::_('LIB_DCAICHAT_WIDGET_NEW_CHAT'),
            ],
        ];
    }

    private function contactUrl(Settings $settings): string
    {
        $url = trim((string) $settings->get('contact_url', ''));

        return $url === '' ? '' : (string) Route::_($url, false);
    }

    private function csrfToken(): string
    {
        try {
            return (string) \Joomla\CMS\Session\Session::getFormToken();
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function languageTag(): string
    {
        try {
            return (string) \Joomla\CMS\Factory::getLanguage()->getTag();
        } catch (\Throwable $e) {
            return '*';
        }
    }

    /**
     * Inline CSS custom properties for one widget instance.
     */
    public function cssVariables(array $config): string
    {
        $s = $config['style'];

        return implode(';', [
            '--dcaichat-bg:' . $s['chat_bg'],
            '--dcaichat-text:' . $s['chat_text'],
            '--dcaichat-q-bg:' . $s['question_bg'],
            '--dcaichat-q-text:' . $s['question_text'],
            '--dcaichat-a-bg:' . $s['answer_bg'],
            '--dcaichat-a-text:' . $s['answer_text'],
            '--dcaichat-btn-bg:' . $s['button_bg'],
            '--dcaichat-btn-text:' . $s['button_text'],
            '--dcaichat-accent:' . $s['accent'],
            '--dcaichat-radius:' . $s['radius'] . 'px',
            '--dcaichat-start-title:' . $s['start_title'],
            '--dcaichat-start-text:' . $s['start_text'],
            // "Powered by" colour is always the inverse of the chat background.
            '--dcaichat-powered:' . Color::contrast($s['chat_bg']),
        ]);
    }
}
