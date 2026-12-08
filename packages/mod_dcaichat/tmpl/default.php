<?php
/**
 * Design Cart AI Chat — module layout (inline ChatGPT-style window).
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

if (!empty($dcaichat_error)) {
    echo '<div class="dcaichat-error">' . Text::_('MOD_DCAICHAT_LIBRARY_ERROR') . '</div>';
    return;
}

$config   = $config ?? [];
$ai       = $config['ai'] ?? [];
$behaviour = $config['behaviour'] ?? [];
$style    = $config['style'] ?? [];
$uid      = 'dcaichat-module-' . (int) $module->id;
$suggestions = (array) ($behaviour['intro_suggestions'] ?? []);
$aiJson = json_encode($ai, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$subtitle = trim((string) ($behaviour['subtitle'] ?? ''));
$welcome = trim((string) ($behaviour['welcome'] ?? ''));
?>

<div class="dcaichat dcaichat--module" id="<?php echo $uid; ?>"
     data-dcai
     data-dcai-view="start"
     data-dcai-ai="<?php echo htmlspecialchars((string) $aiJson, ENT_QUOTES, 'UTF-8'); ?>"
     style="<?php echo htmlspecialchars((string) $cssVariables, ENT_QUOTES, 'UTF-8'); ?>">

    <div class="dcaichat-window">
        <div class="dcaichat-start" data-dcai-start>
            <span class="dcaichat-start__mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.7 9.7 0 0 1-3.2-.5L3 21l1.6-5.8A8.4 8.4 0 1 1 21 11.5z"/>
                </svg>
            </span>
            <h2 class="dcaichat-start__title"><?php echo htmlspecialchars((string) ($behaviour['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h2>
            <?php $startText = trim((string) ($behaviour['welcome'] ?? '')); ?>
            <?php if ($startText !== '') : ?>
                <p class="dcaichat-start__text"><?php echo nl2br(htmlspecialchars($startText, ENT_QUOTES, 'UTF-8')); ?></p>
            <?php elseif ($subtitle !== '') : ?>
                <p class="dcaichat-start__text"><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>

        <header class="dcaichat-head">
            <span class="dcaichat-head__mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 9.7 9.7 0 0 1-3.2-.5L3 21l1.6-5.8A8.4 8.4 0 1 1 21 11.5z"/>
                </svg>
            </span>
            <div class="dcaichat-head__text">
                <span class="dcaichat-head__title"><?php echo htmlspecialchars((string) ($behaviour['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                <?php if ($subtitle !== '') : ?>
                    <span class="dcaichat-head__sub"><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
            <div class="dcaichat-head__actions">
                <button type="button" class="dcaichat-new" data-dcai-new title="<?php echo Text::_('LIB_DCAICHAT_WIDGET_NEW_CHAT'); ?>">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                        <path d="M3 3v5h5"/>
                    </svg>
                    <span><?php echo Text::_('LIB_DCAICHAT_WIDGET_NEW_CHAT'); ?></span>
                </button>
            </div>
        </header>

        <div class="dcaichat-log" data-dcai-log>
            <div class="dcaichat-intro" data-dcai-intro>
                <?php if ($welcome !== '') : ?>
                    <p class="dcaichat-intro__welcome"><?php echo nl2br(htmlspecialchars($welcome, ENT_QUOTES, 'UTF-8')); ?></p>
                <?php endif; ?>
                <?php if ($suggestions !== []) : ?>
                    <div class="dcaichat-suggestions">
                        <?php foreach ($suggestions as $suggestion) : ?>
                            <button type="button" class="dcaichat-suggestion" data-dcai-suggestion>
                                <?php echo htmlspecialchars((string) $suggestion, ENT_QUOTES, 'UTF-8'); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <form class="dcaichat-composer" data-dcai-form>
            <label class="dcaichat-composer__field">
                <span class="visually-hidden"><?php echo Text::_('MOD_DCAICHAT_INPUT_LABEL'); ?></span>
                <textarea rows="1"
                          data-dcai-input
                          placeholder="<?php echo htmlspecialchars((string) ($behaviour['placeholder'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                          aria-label="<?php echo htmlspecialchars((string) ($behaviour['placeholder'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"></textarea>
            </label>
            <button type="submit" class="dcaichat-send" data-dcai-send aria-label="<?php echo Text::_('LIB_DCAICHAT_WIDGET_SEND'); ?>">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 2 11 13"/>
                    <path d="M22 2 15 22l-4-9-9-4 20-7z"/>
                </svg>
            </button>
        </form>

        <div class="dcaichat-powered">
            Powered by <a href="https://www.designcart.pl" target="_blank" rel="noopener noreferrer">Design Cart</a> AI Chat
        </div>
    </div>
</div>
