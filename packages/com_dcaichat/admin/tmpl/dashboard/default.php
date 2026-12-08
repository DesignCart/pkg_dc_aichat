<?php
/**
 * Design Cart AI Chat — dashboard template.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$stats = $this->stats ?? [];
$enabled = !empty($stats['enabled']);
$ready = (int) ($stats['vectors'] ?? 0);
$total = (int) ($stats['articles'] ?? 0);
?>

<div class="dc-page dcaichat-admin">
    <div class="dc-hero">
        <div class="dc-hero__mesh"></div>
        <img class="dc-hero__logo" src="<?php echo Uri::root(true); ?>/media/com_dcaichat/admin/img/dc-logo-white.png" alt="" aria-hidden="true">
        <div class="dc-hero__orb dc-hero__orb--1"></div>
        <div class="dc-hero__orb dc-hero__orb--2"></div>
        <div class="dc-hero__inner">
            <div class="dc-hero__row">
                <div class="dc-hero__brand">
                    <span class="dc-hero__icon"><i class="fa fa-comments" aria-hidden="true"></i></span>
                    <div>
                        <p class="dc-hero__eyebrow">Design Cart</p>
                        <h1 class="dc-hero__title"><?php echo Text::_('COM_DCAICHAT_DASHBOARD'); ?></h1>
                    </div>
                </div>
                <div class="dc-hero__actions">
                    <a class="dc-btn dc-btn--light" href="<?php echo DcaichatHelper::settingsUrl(); ?>">
                        <i class="fa fa-sliders" aria-hidden="true"></i> <?php echo Text::_('COM_DCAICHAT_SETTINGS'); ?>
                    </a>
                    <a class="dc-btn dc-btn--ghost" href="<?php echo DcaichatHelper::articlesUrl(); ?>" title="<?php echo Text::_('COM_DCAICHAT_ARTICLES'); ?>">
                        <i class="fa fa-list" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <ul class="dc-hero__bc">
                <li><?php echo Text::_('COM_DCAICHAT_BREADCRUMB_COMPONENTS'); ?></li>
                <li><?php echo Text::_('COM_DCAICHAT'); ?></li>
            </ul>
        </div>
    </div>

    <div class="dc-page__wrap">
        <div class="dcaichat-dashboard">
            <div class="dcaichat-summary">
                <div class="dcaichat-summary__item">
                    <span class="dcaichat-summary__value"><?php echo $total; ?></span>
                    <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_ARTICLES'); ?></span>
                </div>
                <div class="dcaichat-summary__item">
                    <span class="dcaichat-summary__value"><?php echo $ready; ?></span>
                    <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_VECTORS'); ?></span>
                </div>
                <div class="dcaichat-summary__item">
                    <span class="dcaichat-status <?php echo $enabled ? 'is-on' : 'is-off'; ?>">
                        <?php echo $enabled ? Text::_('COM_DCAICHAT_STATUS_ON') : Text::_('COM_DCAICHAT_STATUS_OFF'); ?>
                    </span>
                    <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_CHAT'); ?></span>
                </div>
            </div>

            <?php
            $issues = [];

            if (empty($stats['enabled'])) {
                $issues[] = Text::_('COM_DCAICHAT_DIAG_CHAT_OFF');
            }
            if (empty($stats['chat_key'])) {
                $issues[] = Text::_('COM_DCAICHAT_DIAG_CHAT_KEY');
            }
            if (empty($stats['embed_key'])) {
                $issues[] = Text::_('COM_DCAICHAT_DIAG_EMBED_KEY');
            }
            if ((int) ($stats['vectors'] ?? 0) < 1) {
                $issues[] = Text::_('COM_DCAICHAT_DIAG_NO_VECTORS');
            }
            ?>
            <?php if ($issues !== []) : ?>
                <div class="dcaichat-alert is-warning">
                    <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                    <div>
                        <strong><?php echo Text::_('COM_DCAICHAT_DIAG_TITLE'); ?></strong>
                        <ul class="dcaichat-diag-list">
                            <?php foreach ($issues as $issue) : ?>
                                <li><?php echo $issue; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="dcaichat-tiles">
                <a class="dcaichat-tile" href="<?php echo DcaichatHelper::articlesUrl(); ?>">
                    <span class="dcaichat-tile__icon"><i class="fa fa-files-o" aria-hidden="true"></i></span>
                    <span class="dcaichat-tile__body">
                        <span class="dcaichat-tile__title"><?php echo Text::_('COM_DCAICHAT_TILE_ARTICLES_TITLE'); ?></span>
                        <span class="dcaichat-tile__desc"><?php echo Text::_('COM_DCAICHAT_TILE_ARTICLES_DESC'); ?></span>
                        <span class="dcaichat-tile__meta"><?php echo Text::sprintf('COM_DCAICHAT_TILE_ARTICLES_META', $ready, $total); ?></span>
                    </span>
                    <span class="dcaichat-tile__arrow"><i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                </a>

                <a class="dcaichat-tile" href="<?php echo DcaichatHelper::settingsUrl(); ?>">
                    <span class="dcaichat-tile__icon"><i class="fa fa-sliders" aria-hidden="true"></i></span>
                    <span class="dcaichat-tile__body">
                        <span class="dcaichat-tile__title"><?php echo Text::_('COM_DCAICHAT_TILE_SETTINGS_TITLE'); ?></span>
                        <span class="dcaichat-tile__desc"><?php echo Text::_('COM_DCAICHAT_TILE_SETTINGS_DESC'); ?></span>
                        <span class="dcaichat-tile__meta">
                            <?php
                            echo Text::sprintf(
                                'COM_DCAICHAT_TILE_SETTINGS_META',
                                !empty($stats['chat_key']) ? Text::_('COM_DCAICHAT_KEY_READY') : Text::_('COM_DCAICHAT_KEY_MISSING'),
                                !empty($stats['embed_key']) ? Text::_('COM_DCAICHAT_KEY_READY') : Text::_('COM_DCAICHAT_KEY_MISSING')
                            );
                            ?>
                        </span>
                    </span>
                    <span class="dcaichat-tile__arrow"><i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                </a>
            </div>

            <div class="dcaichat-note">
                <i class="fa fa-info-circle" aria-hidden="true"></i>
                <div>
                    <strong><?php echo Text::_('COM_DCAICHAT_DASHBOARD_HELP_TITLE'); ?></strong>
                    <p><?php echo Text::_('COM_DCAICHAT_DASHBOARD_HELP_TEXT'); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>
