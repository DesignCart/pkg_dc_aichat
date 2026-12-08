<?php
/**
 * Design Cart AI Chat — popup widget markup.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Chat;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

final class WidgetRenderer
{
    /**
     * Renders the floating-button + side-panel widget used by the system plugin.
     */
    public function popup(array $config, string $cssVariables): string
    {
        $ai          = $config['ai'] ?? [];
        $behaviour   = $config['behaviour'] ?? [];
        $uid         = 'dcaichat-widget-' . substr(md5((string) ($config['uid'] ?? uniqid())), 0, 6);
        $position    = ($behaviour['position'] ?? 'right') === 'left' ? 'left' : 'right';
        $suggestions = (array) ($behaviour['intro_suggestions'] ?? []);
        $aiJson      = json_encode($ai, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $title       = (string) ($behaviour['title'] ?? '');
        $subtitle    = trim((string) ($behaviour['subtitle'] ?? ''));
        $welcome     = trim((string) ($behaviour['welcome'] ?? ''));
        $placeholder = (string) ($behaviour['placeholder'] ?? '');
        $buttonLabel = (string) ($behaviour['button_label'] ?? '');

        $esc = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        $html  = '<div class="dcaichat dcaichat--widget dcaichat--' . $position . '" id="' . $uid . '" data-dcai data-dcai-ai="' . $esc((string) $aiJson) . '" style="' . $esc($cssVariables) . '">';
        $html .= '<button type="button" class="dcaichat-fab" data-dcai-open aria-label="' . $esc(Text::_('LIB_DCAICHAT_WIDGET_OPEN')) . '">';
        $html .= '<span class="dcaichat-fab__icon" aria-hidden="true">';
        $html .= '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.7 9.7 0 0 1-3.2-.5L3 21l1.6-5.8A8.4 8.4 0 1 1 21 11.5z"/></svg>';
        $html .= '</span>';
        $html .= '<span class="dcaichat-fab__label">' . $esc($buttonLabel) . '</span>';
        $html .= '</button>';

        $html .= '<div class="dcaichat-widget-overlay" data-dcai-overlay hidden></div>';
        $html .= '<section class="dcaichat-window dcaichat-window--widget" data-dcai-panel hidden aria-hidden="true" role="dialog" aria-modal="false" aria-label="' . $esc($title) . '">';
        $html .= '<header class="dcaichat-head">';
        $html .= '<span class="dcaichat-head__mark" aria-hidden="true">';
        $html .= '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.7 9.7 0 0 1-3.2-.5L3 21l1.6-5.8A8.4 8.4 0 1 1 21 11.5z"/></svg>';
        $html .= '</span>';
        $html .= '<div class="dcaichat-head__text"><span class="dcaichat-head__title">' . $esc($title) . '</span>';

        if ($subtitle !== '') {
            $html .= '<span class="dcaichat-head__sub">' . $esc($subtitle) . '</span>';
        }

        $html .= '</div>';
        $html .= '<div class="dcaichat-head__actions">';
        $html .= '<button type="button" class="dcaichat-new" data-dcai-new title="' . $esc(Text::_('LIB_DCAICHAT_WIDGET_NEW_CHAT')) . '">';
        $html .= '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>';
        $html .= '<span>' . $esc(Text::_('LIB_DCAICHAT_WIDGET_NEW_CHAT')) . '</span>';
        $html .= '</button>';
        $html .= '<button type="button" class="dcaichat-close" data-dcai-close aria-label="' . $esc(Text::_('LIB_DCAICHAT_WIDGET_CLOSE')) . '">&times;</button>';
        $html .= '</div>';
        $html .= '</header>';

        $html .= '<div class="dcaichat-log" data-dcai-log><div class="dcaichat-intro" data-dcai-intro>';

        if ($welcome !== '') {
            $html .= '<p class="dcaichat-intro__welcome">' . nl2br($esc($welcome)) . '</p>';
        }

        if ($suggestions !== []) {
            $html .= '<div class="dcaichat-suggestions">';

            foreach ($suggestions as $suggestion) {
                $html .= '<button type="button" class="dcaichat-suggestion" data-dcai-suggestion>' . $esc((string) $suggestion) . '</button>';
            }

            $html .= '</div>';
        }

        $html .= '</div></div>';

        $html .= '<form class="dcaichat-composer" data-dcai-form>';
        $html .= '<label class="dcaichat-composer__field"><span class="visually-hidden">' . $esc($placeholder) . '</span>';
        $html .= '<textarea rows="1" data-dcai-input placeholder="' . $esc($placeholder) . '" aria-label="' . $esc($placeholder) . '"></textarea></label>';
        $html .= '<button type="submit" class="dcaichat-send" data-dcai-send aria-label="' . $esc(Text::_('LIB_DCAICHAT_WIDGET_SEND')) . '">';
        $html .= '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/></svg>';
        $html .= '</button></form>';

        $html .= '<div class="dcaichat-powered">Powered by <a href="https://www.designcart.pl" target="_blank" rel="noopener noreferrer">Design Cart</a> AI Chat</div>';
        $html .= '</section>';
        $html .= '</div>';

        return $html;
    }
}
