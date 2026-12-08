<?php
/**
 * Design Cart AI Chat — article list template.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

$items = $this->items ?? [];
$stats = $this->stats ?? [];
$categories = $this->categories ?? [];
$activeCategory = (int) ($this->activeCategory ?? 0);
$token = Session::getFormToken();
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
                    <span class="dc-hero__icon"><i class="fa fa-files-o" aria-hidden="true"></i></span>
                    <div>
                        <p class="dc-hero__eyebrow">Design Cart AI Chat</p>
                        <h1 class="dc-hero__title"><?php echo Text::_('COM_DCAICHAT_ARTICLES'); ?></h1>
                    </div>
                </div>
                <div class="dc-hero__actions">
                    <button type="button" class="dc-btn dc-btn--light" id="dcaichat-vectorize-selected">
                        <i class="fa fa-magic" aria-hidden="true"></i> <?php echo Text::_('COM_DCAICHAT_VECTORIZE_SELECTED'); ?>
                    </button>
                    <a class="dc-btn dc-btn--ghost" href="<?php echo DcaichatHelper::dashboardUrl(); ?>">
                        <i class="fa fa-arrow-left" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <ul class="dc-hero__bc">
                <li><a href="<?php echo DcaichatHelper::dashboardUrl(); ?>"><?php echo Text::_('COM_DCAICHAT_DASHBOARD'); ?></a></li>
                <li><?php echo Text::_('COM_DCAICHAT_ARTICLES'); ?></li>
            </ul>
        </div>
    </div>

    <div class="dc-page__wrap">
        <div class="dc-form-card dcaichat-card">
            <div class="dc-form-card__body">
                <div class="dcaichat-summary dcaichat-summary--compact">
                    <div class="dcaichat-summary__item">
                        <span class="dcaichat-summary__value"><?php echo (int) ($stats['articles'] ?? 0); ?></span>
                        <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_ARTICLES'); ?></span>
                    </div>
                    <?php if (!empty($stats['offers'])) : ?>
                        <div class="dcaichat-summary__item">
                            <span class="dcaichat-summary__value"><?php echo (int) $stats['offers']; ?></span>
                            <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_OFFERS'); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="dcaichat-summary__item is-ok">
                        <span class="dcaichat-summary__value"><?php echo (int) ($stats['ready'] ?? 0); ?></span>
                        <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_READY'); ?></span>
                    </div>
                    <div class="dcaichat-summary__item is-warn">
                        <span class="dcaichat-summary__value"><?php echo (int) ($stats['stale'] ?? 0); ?></span>
                        <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_STALE'); ?></span>
                    </div>
                    <div class="dcaichat-summary__item">
                        <span class="dcaichat-summary__value"><?php echo (int) ($stats['missing'] ?? 0); ?></span>
                        <span class="dcaichat-summary__label"><?php echo Text::_('COM_DCAICHAT_STAT_MISSING'); ?></span>
                    </div>
                </div>

                <form class="dcaichat-filter" method="get" action="<?php echo Route::_('index.php', false); ?>">
                    <input type="hidden" name="option" value="com_dcaichat">
                    <input type="hidden" name="view" value="articles">

                    <span class="dcaichat-filter__icon" aria-hidden="true"><i class="fa fa-filter"></i></span>
                    <label class="dcaichat-filter__label" for="dcaichat-filter-catid">
                        <?php echo Text::_('COM_DCAICHAT_FILTER_CATEGORY'); ?>
                    </label>

                    <span class="dcaichat-select">
                        <select id="dcaichat-filter-catid" name="catid">
                            <option value="0"><?php echo Text::_('COM_DCAICHAT_FILTER_ALL_CATEGORIES'); ?></option>
                            <?php foreach ($categories as $category) : ?>
                                <?php $categoryLabel = (string) $category->title . ' (' . (int) $category->article_count . ')'; ?>
                                <option value="<?php echo (int) $category->id; ?>"<?php echo $activeCategory === (int) $category->id ? ' selected' : ''; ?>><?php echo htmlspecialchars($categoryLabel, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="dcaichat-select__chevron" aria-hidden="true"><i class="fa fa-angle-down"></i></span>
                    </span>

                    <button type="submit" class="dcaichat-filter__apply">
                        <i class="fa fa-check" aria-hidden="true"></i> <?php echo Text::_('COM_DCAICHAT_FILTER_APPLY'); ?>
                    </button>

                    <?php if ($activeCategory > 0) : ?>
                        <a class="dcaichat-filter__reset" href="<?php echo DcaichatHelper::articlesUrl(); ?>" title="<?php echo Text::_('COM_DCAICHAT_FILTER_RESET'); ?>">
                            <i class="fa fa-times" aria-hidden="true"></i>
                            <span><?php echo Text::_('COM_DCAICHAT_FILTER_RESET'); ?></span>
                        </a>
                    <?php endif; ?>
                </form>

                <div class="dcaichat-alert" id="dcaichat-article-alert" hidden></div>

                <form id="dcaichat-articles-form"
                      data-vector-url="<?php echo DcaichatHelper::vectorizeUrl(); ?>"
                      data-token="<?php echo $token; ?>">
                    <?php echo HTMLHelper::_('form.token'); ?>

                    <div class="dcaichat-table-wrap">
                        <table class="dcaichat-table">
                            <thead>
                                <tr>
                                    <th class="dcaichat-table__check">
                                        <input type="checkbox" id="dcaichat-check-all" aria-label="<?php echo Text::_('COM_DCAICHAT_SELECT_ALL'); ?>">
                                    </th>
                                    <th><?php echo Text::_('COM_DCAICHAT_COL_TITLE'); ?></th>
                                    <th><?php echo Text::_('COM_DCAICHAT_COL_LANGUAGE'); ?></th>
                                    <th><?php echo Text::_('COM_DCAICHAT_COL_CATEGORY'); ?></th>
                                    <th><?php echo Text::_('COM_DCAICHAT_COL_VECTOR'); ?></th>
                                    <th class="dcaichat-table__actions"><?php echo Text::_('COM_DCAICHAT_COL_ACTIONS'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($items === []) : ?>
                                <tr>
                                    <td colspan="6" class="dcaichat-table__empty"><?php echo $activeCategory > 0 ? Text::_('COM_DCAICHAT_NO_ARTICLES_FILTERED') : Text::_('COM_DCAICHAT_NO_ARTICLES'); ?></td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ($items as $item) : ?>
                                    <?php
                                    $state = (string) $item->vector_state;
                                    $badgeClass = $state === 'ready' ? 'is-ok' : ($state === 'stale' ? 'is-warn' : 'is-off');
                                    $badgeText = $state === 'ready'
                                        ? Text::_('COM_DCAICHAT_VECTOR_READY')
                                        : ($state === 'stale' ? Text::_('COM_DCAICHAT_VECTOR_STALE') : Text::_('COM_DCAICHAT_VECTOR_MISSING'));
                                    $buttonText = $state === 'none'
                                        ? Text::_('COM_DCAICHAT_VECTORIZE')
                                        : Text::_('COM_DCAICHAT_VECTORIZE_UPDATE');
                                    $source = (string) ($item->source ?? 'article');
                                    $sourceKey = (string) ($item->source_key ?? $item->id);
                                    $rowKey = $source . '|' . $sourceKey;
                                    $editUrl = (string) ($item->edit_url ?? '');
                                    ?>
                                    <tr data-source="<?php echo htmlspecialchars($source, ENT_QUOTES, 'UTF-8'); ?>" data-key="<?php echo htmlspecialchars($sourceKey, ENT_QUOTES, 'UTF-8'); ?>">
                                        <td class="dcaichat-table__check">
                                            <input type="checkbox" name="cid[]" value="<?php echo htmlspecialchars($rowKey, ENT_QUOTES, 'UTF-8'); ?>" class="dcaichat-row-check" aria-label="<?php echo Text::sprintf('COM_DCAICHAT_SELECT_ARTICLE', $item->title); ?>">
                                        </td>
                                        <td>
                                            <?php if ($source === 'dcmagic') : ?>
                                                <span class="dcaichat-source-badge"><?php echo Text::_('COM_DCAICHAT_SOURCE_OFFER'); ?></span>
                                            <?php endif; ?>
                                            <a class="dcaichat-table__title" href="<?php echo $editUrl; ?>"><?php echo htmlspecialchars((string) $item->title, ENT_QUOTES, 'UTF-8'); ?></a>
                                            <span class="dcaichat-table__id"><?php echo $source === 'dcmagic' ? htmlspecialchars($sourceKey, ENT_QUOTES, 'UTF-8') : '#' . (int) $item->id; ?></span>
                                        </td>
                                        <td><span class="dcaichat-lang"><?php echo htmlspecialchars((string) ($item->language ?: '*'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                        <td><?php echo htmlspecialchars((string) ($item->category_title ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <span class="dcaichat-badge <?php echo $badgeClass; ?>" data-ready-label="<?php echo Text::_('COM_DCAICHAT_VECTOR_READY'); ?>"><?php echo $badgeText; ?></span>
                                            <?php if (!empty($item->vector)) : ?>
                                                <span class="dcaichat-table__meta">
                                                    <?php echo Text::sprintf('COM_DCAICHAT_VECTOR_META', (int) $item->vector->dims, (string) $item->vector->model); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="dcaichat-table__actions">
                                            <button type="button"
                                                    class="dc-btn dc-btn--primary dc-btn--sm dcaichat-vectorize"
                                                    data-source="<?php echo htmlspecialchars($source, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-key="<?php echo htmlspecialchars($sourceKey, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-busy-label="<?php echo Text::_('COM_DCAICHAT_VECTORIZING'); ?>">
                                                <i class="fa fa-magic" aria-hidden="true"></i> <?php echo $buttonText; ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
