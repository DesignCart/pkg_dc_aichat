<?php
/**
 * Design Cart AI Chat — settings template (tabbed, DC Interface style).
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use DesignCart\Component\Dcaichat\Administrator\Helper\DcaichatHelper;
use DesignCart\Library\Dcaichat\Settings\AiDefaults;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

$form     = $this->form;
$providers = $this->providers ?: AiDefaults::providers();
$embeddingProviders = $this->embeddingProviders ?: AiDefaults::embeddingProviders();
$token    = Session::getFormToken();
$params   = (array) ($this->params ?? []);
$contactLanguages = $this->contactLanguages ?? [];
$contactMenuItems = $this->contactMenuItems ?? [];
$contactPages     = $this->contactPages ?? [];
$value    = static fn (string $name, string $default = '') => (string) ($params[$name] ?? $default);
$providersJson = json_encode(array_values($providers), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$tabs = [
    'general'    => ['icon' => 'fa-cog', 'label' => Text::_('COM_DCAICHAT_SETTINGS_TAB_GENERAL')],
    'chat'       => ['icon' => 'fa-comments', 'label' => Text::_('COM_DCAICHAT_SETTINGS_TAB_CHAT')],
    'embeddings' => ['icon' => 'fa-cubes', 'label' => Text::_('COM_DCAICHAT_SETTINGS_TAB_EMBEDDINGS')],
    'retrieval'  => ['icon' => 'fa-sliders', 'label' => Text::_('COM_DCAICHAT_SETTINGS_TAB_RETRIEVAL')],
];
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
                    <span class="dc-hero__icon"><i class="fa fa-sliders" aria-hidden="true"></i></span>
                    <div>
                        <p class="dc-hero__eyebrow">Design Cart AI Chat</p>
                        <h1 class="dc-hero__title"><?php echo Text::_('COM_DCAICHAT_SETTINGS'); ?></h1>
                    </div>
                </div>
                <div class="dc-hero__actions">
                    <button type="submit" form="dcaichat-settings-form" class="dc-btn dc-btn--light">
                        <i class="fa fa-save" aria-hidden="true"></i> <?php echo Text::_('JSAVE'); ?>
                    </button>
                    <a class="dc-btn dc-btn--ghost" href="<?php echo DcaichatHelper::dashboardUrl(); ?>">
                        <i class="fa fa-arrow-left" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <ul class="dc-hero__bc">
                <li><a href="<?php echo DcaichatHelper::dashboardUrl(); ?>"><?php echo Text::_('COM_DCAICHAT_DASHBOARD'); ?></a></li>
                <li><?php echo Text::_('COM_DCAICHAT_SETTINGS'); ?></li>
            </ul>
        </div>
    </div>

    <div class="dc-page__wrap">
        <div class="dc-form-card">
            <div class="dc-interface">
                <form id="dcaichat-settings-form"
                      class="dc-form dc-form--full"
                      novalidate
                      action="<?php echo Route::_('index.php?option=com_dcaichat', false); ?>"
                      method="post"
                      data-providers="<?php echo htmlspecialchars((string) $providersJson, ENT_QUOTES, 'UTF-8'); ?>"
                      data-test-url="<?php echo Route::_('index.php?option=com_dcaichat&task=settings.testjson&format=json', false); ?>"
                      data-save-url="<?php echo Route::_('index.php?option=com_dcaichat&task=settings.savejson&format=json', false); ?>"
                      data-dashboard-url="<?php echo DcaichatHelper::dashboardUrl(); ?>"
                      data-csrf-token="<?php echo htmlspecialchars((string) $token, ENT_QUOTES, 'UTF-8'); ?>">

                    <input type="hidden" name="option" value="com_dcaichat">
                    <input type="hidden" name="task" value="settings.apply">

                    <nav class="dc-nav dc-tabs" role="tablist">
                        <?php $first = true; foreach ($tabs as $key => $tab) : ?>
                            <button type="button"
                                    class="dc-nav__btn dc-tabs__btn<?php echo $first ? ' dc-active' : ''; ?>"
                                    data-dc-tab="dcaichat-tab-<?php echo $key; ?>"
                                    role="tab"
                                    aria-selected="<?php echo $first ? 'true' : 'false'; ?>">
                                <i class="fa <?php echo $tab['icon']; ?>" aria-hidden="true"></i> <?php echo $tab['label']; ?>
                            </button>
                            <?php $first = false; endforeach; ?>
                    </nav>

                    <div class="dc-form-card__body">

                        <div id="dcaichat-tab-general" class="dc-tab-panel dc-active" role="tabpanel">
                            <div class="dc-section-card dc-section">
                                <div class="dc-section-card__head">
                                    <span class="dc-section-card__icon"><i class="fa fa-power-off" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="dc-section-card__title"><?php echo Text::_('COM_DCAICHAT_SECTION_STATUS'); ?></h3>
                                        <p class="dc-section-card__sub"><?php echo Text::_('COM_DCAICHAT_SECTION_STATUS_SUB'); ?></p>
                                    </div>
                                </div>

                                <label class="dcaichat-switch">
                                    <input type="hidden" name="jform[params][enabled]" value="0">
                                    <input class="dcaichat-switch__input" type="checkbox" name="jform[params][enabled]" value="1" <?php echo (int) $value('enabled', '1') ? 'checked' : ''; ?>>
                                    <span class="dcaichat-switch__track"></span>
                                    <span class="dcaichat-switch__label"><?php echo Text::_('COM_DCAICHAT_FIELD_ENABLED'); ?></span>
                                </label>
                                <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_ENABLED_DESC'); ?></p>

                                <label class="dcaichat-switch">
                                    <input type="hidden" name="jform[params][auto_vectorize]" value="0">
                                    <input class="dcaichat-switch__input" type="checkbox" name="jform[params][auto_vectorize]" value="1" <?php echo (int) $value('auto_vectorize', '0') ? 'checked' : ''; ?>>
                                    <span class="dcaichat-switch__track"></span>
                                    <span class="dcaichat-switch__label"><?php echo Text::_('COM_DCAICHAT_FIELD_AUTO_VECTORIZE'); ?></span>
                                </label>
                                <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_AUTO_VECTORIZE_DESC'); ?></p>

                                <label class="dcaichat-switch">
                                    <input type="hidden" name="jform[params][show_sources]" value="0">
                                    <input class="dcaichat-switch__input" type="checkbox" name="jform[params][show_sources]" value="1" <?php echo (int) $value('show_sources', '1') ? 'checked' : ''; ?>>
                                    <span class="dcaichat-switch__track"></span>
                                    <span class="dcaichat-switch__label"><?php echo Text::_('COM_DCAICHAT_FIELD_SHOW_SOURCES'); ?></span>
                                </label>
                                <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_SHOW_SOURCES_DESC'); ?></p>

                                <label class="dcaichat-switch">
                                    <input type="hidden" name="jform[params][save_chats]" value="0">
                                    <input class="dcaichat-switch__input" type="checkbox" name="jform[params][save_chats]" value="1" <?php echo (int) $value('save_chats', '1') ? 'checked' : ''; ?>>
                                    <span class="dcaichat-switch__track"></span>
                                    <span class="dcaichat-switch__label"><?php echo Text::_('COM_DCAICHAT_FIELD_SAVE_CHATS'); ?></span>
                                </label>
                                <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_SAVE_CHATS_DESC'); ?></p>

                                <div class="dc-field">
                                    <label class="dc-label" for="dcaichat-history-turns"><?php echo Text::_('COM_DCAICHAT_FIELD_HISTORY_TURNS'); ?></label>
                                    <input class="dc-input" type="number" id="dcaichat-history-turns"
                                           name="jform[params][history_turns]"
                                           min="0" max="20" step="1"
                                           value="<?php echo (int) $value('history_turns', '6'); ?>">
                                    <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_HISTORY_TURNS_DESC'); ?></p>
                                </div>
                            </div>

                            <div class="dc-section-card dc-section">
                                <div class="dc-section-card__head">
                                    <span class="dc-section-card__icon"><i class="fa fa-comment" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="dc-section-card__title"><?php echo Text::_('COM_DCAICHAT_SECTION_ANSWERS'); ?></h3>
                                        <p class="dc-section-card__sub"><?php echo Text::_('COM_DCAICHAT_SECTION_ANSWERS_SUB'); ?></p>
                                    </div>
                                </div>

                                <div class="dc-field">
                                    <label class="dc-label" for="dcaichat-system-prompt"><?php echo Text::_('COM_DCAICHAT_FIELD_SYSTEM_PROMPT'); ?></label>
                                    <textarea class="dc-input" id="dcaichat-system-prompt" name="jform[params][system_prompt]" rows="7"><?php echo htmlspecialchars((string) $value('system_prompt', AiDefaults::defaultSystemPrompt()), ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_SYSTEM_PROMPT_DESC'); ?></p>
                                </div>

                                <div class="dc-field">
                                    <label class="dc-label" for="dcaichat-unknown-text"><?php echo Text::_('COM_DCAICHAT_FIELD_UNKNOWN_TEXT'); ?></label>
                                    <textarea class="dc-input" id="dcaichat-unknown-text" name="jform[params][unknown_text]" rows="3"><?php echo htmlspecialchars((string) $value('unknown_text', Text::_('COM_DCAICHAT_DEFAULT_UNKNOWN')), ENT_QUOTES, 'UTF-8'); ?></textarea>
                                    <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_UNKNOWN_TEXT_DESC'); ?></p>
                                </div>

                                <div class="dcaichat-contact-pages">
                                    <div class="dcaichat-contact-pages__head">
                                        <h4 class="dcaichat-contact-pages__title"><?php echo Text::_('COM_DCAICHAT_CONTACT_PAGES_TITLE'); ?></h4>
                                        <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_CONTACT_PAGES_DESC'); ?></p>
                                    </div>

                                    <div class="dcaichat-contact-pages__grid">
                                        <?php foreach ($contactLanguages as $language) : ?>
                                            <?php
                                            $langCode = (string) $language['code'];
                                            $langId   = 'dcaichat-contact-' . preg_replace('/[^a-z0-9_-]/i', '-', $langCode);
                                            $selected = (int) ($contactPages[$langCode] ?? 0);
                                            ?>
                                            <div class="dcaichat-contact-page">
                                                <label class="dc-label" for="<?php echo $langId; ?>"><?php echo htmlspecialchars((string) $language['title'], ENT_QUOTES, 'UTF-8'); ?></label>
                                                <select class="dc-select" id="<?php echo $langId; ?>" name="jform[params][contact_pages][<?php echo htmlspecialchars($langCode, ENT_QUOTES, 'UTF-8'); ?>]">
                                                    <option value="0"><?php echo Text::_('COM_DCAICHAT_CONTACT_PAGE_NONE'); ?></option>
                                                    <?php foreach ($contactMenuItems as $menuItem) : ?>
                                                        <?php
                                                        $itemLang = (string) ($menuItem->language ?? '*');

                                                        if ($langCode !== '*' && $itemLang !== '*' && $itemLang !== $langCode) {
                                                            continue;
                                                        }
                                                        ?>
                                                        <option value="<?php echo (int) $menuItem->id; ?>"<?php echo $selected === (int) $menuItem->id ? ' selected' : ''; ?>>
                                                            <?php echo htmlspecialchars((string) $menuItem->title, ENT_QUOTES, 'UTF-8'); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <input type="hidden" name="jform[params][contact_url]" value="<?php echo htmlspecialchars((string) $value('contact_url'), ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="jform[params][contact_label]" value="<?php echo htmlspecialchars((string) $value('contact_label', Text::_('COM_DCAICHAT_DEFAULT_CONTACT_LABEL')), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>

                        <div id="dcaichat-tab-chat" class="dc-tab-panel" role="tabpanel">
                            <div class="dc-section-card dc-section">
                                <div class="dc-section-card__head">
                                    <span class="dc-section-card__icon"><i class="fa fa-comments" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="dc-section-card__title"><?php echo Text::_('COM_DCAICHAT_SECTION_CHAT_API'); ?></h3>
                                        <p class="dc-section-card__sub"><?php echo Text::_('COM_DCAICHAT_SECTION_CHAT_API_SUB'); ?></p>
                                    </div>
                                </div>

                                <div class="dcaichat-alert is-info">
                                    <i class="fa fa-info-circle" aria-hidden="true"></i>
                                    <div><?php echo Text::_('COM_DCAICHAT_CHAT_HINT'); ?></div>
                                </div>

                                <div class="dc-row dc-row--2">
                                    <div class="dc-field">
                                        <label class="dc-label" for="dcaichat-chat-provider"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_PROVIDER'); ?></label>
                                        <select class="dc-select" id="dcaichat-chat-provider" name="jform[params][chat_provider]" data-provider-target="chat">
                                            <?php foreach ($providers as $id => $provider) : ?>
                                                <option value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $value('chat_provider', 'openai') === $id ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars((string) $provider['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_PROVIDER_DESC'); ?></p>
                                    </div>
                                    <div class="dc-field">
                                        <label class="dc-label" for="dcaichat-chat-model"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_MODEL'); ?></label>
                                        <input class="dc-input" type="text" id="dcaichat-chat-model" name="jform[params][chat_model]" value="<?php echo htmlspecialchars((string) $value('chat_model', 'gpt-4o-mini'), ENT_QUOTES, 'UTF-8'); ?>" list="dcaichat-chat-models">
                                        <datalist id="dcaichat-chat-models"></datalist>
                                        <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_MODEL_DESC'); ?></p>
                                    </div>
                                </div>

                                <div class="dc-field">
                                    <label class="dc-label" for="dcaichat-chat-endpoint"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_ENDPOINT'); ?></label>
                                    <input class="dc-input" type="url" id="dcaichat-chat-endpoint" name="jform[params][chat_endpoint]" value="<?php echo htmlspecialchars((string) $value('chat_endpoint'), ENT_QUOTES, 'UTF-8'); ?>">
                                    <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_ENDPOINT_DESC'); ?></p>
                                </div>

                                <div class="dc-field">
                                    <label class="dc-label" for="dcaichat-chat-api-key"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_API_KEY'); ?></label>
                                    <input class="dc-input" type="password" id="dcaichat-chat-api-key" name="jform[params][chat_api_key]" value="<?php echo htmlspecialchars((string) $value('chat_api_key'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                    <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_CHAT_API_KEY_DESC'); ?></p>
                                </div>

                                <div class="dc-actions">
                                    <button type="submit" name="task" value="settings.testchat" class="dc-btn dc-btn--light dc-btn--ghost-dark" data-dca-test="chat">
                                        <i class="fa fa-plug" aria-hidden="true"></i> <?php echo Text::_('COM_DCAICHAT_TEST_CHAT'); ?>
                                    </button>
                                    <div class="dcaichat-test-result" data-dca-test-result="chat" role="status" aria-live="polite"></div>
                                </div>
                            </div>
                        </div>

                        <div id="dcaichat-tab-embeddings" class="dc-tab-panel" role="tabpanel">
                            <div class="dc-section-card dc-section">
                                <div class="dc-section-card__head">
                                    <span class="dc-section-card__icon"><i class="fa fa-cubes" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="dc-section-card__title"><?php echo Text::_('COM_DCAICHAT_SECTION_EMBEDDINGS'); ?></h3>
                                        <p class="dc-section-card__sub"><?php echo Text::_('COM_DCAICHAT_SECTION_EMBEDDINGS_SUB'); ?></p>
                                    </div>
                                </div>

                                <div class="dcaichat-alert is-warning">
                                    <i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
                                    <div><?php echo Text::_('COM_DCAICHAT_EMBEDDING_NOTE'); ?></div>
                                </div>

                                <label class="dcaichat-switch">
                                    <input type="hidden" name="jform[params][embedding_same]" value="0">
                                    <input class="dcaichat-switch__input" type="checkbox" name="jform[params][embedding_same]" value="1" <?php echo (int) $value('embedding_same', '1') ? 'checked' : ''; ?> id="dcaichat-embedding-same">
                                    <span class="dcaichat-switch__track"></span>
                                    <span class="dcaichat-switch__label"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_SAME'); ?></span>
                                </label>
                                <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_SAME_DESC'); ?></p>

                                <div id="dcaichat-embedding-fields">
                                    <div class="dc-row dc-row--2">
                                        <div class="dc-field">
                                            <label class="dc-label" for="dcaichat-embedding-provider"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_PROVIDER'); ?></label>
                                            <select class="dc-select" id="dcaichat-embedding-provider" name="jform[params][embedding_provider]" data-provider-target="embedding">
                                                <?php foreach ($embeddingProviders as $id => $provider) : ?>
                                                    <option value="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $value('embedding_provider', 'openai') === $id ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars((string) $provider['name'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_PROVIDER_DESC'); ?></p>
                                        </div>
                                        <div class="dc-field">
                                            <label class="dc-label" for="dcaichat-embedding-model"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_MODEL'); ?></label>
                                            <input class="dc-input" type="text" id="dcaichat-embedding-model" name="jform[params][embedding_model]" value="<?php echo htmlspecialchars((string) $value('embedding_model', 'text-embedding-3-small'), ENT_QUOTES, 'UTF-8'); ?>" list="dcaichat-embedding-models">
                                            <datalist id="dcaichat-embedding-models"></datalist>
                                            <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_MODEL_DESC'); ?></p>
                                        </div>
                                    </div>

                                    <div class="dc-field">
                                        <label class="dc-label" for="dcaichat-embedding-endpoint"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_ENDPOINT'); ?></label>
                                        <input class="dc-input" type="url" id="dcaichat-embedding-endpoint" name="jform[params][embedding_endpoint]" value="<?php echo htmlspecialchars((string) $value('embedding_endpoint'), ENT_QUOTES, 'UTF-8'); ?>">
                                        <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_ENDPOINT_DESC'); ?></p>
                                    </div>

                                    <div class="dc-field">
                                        <label class="dc-label" for="dcaichat-embedding-api-key"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_API_KEY'); ?></label>
                                        <input class="dc-input" type="password" id="dcaichat-embedding-api-key" name="jform[params][embedding_api_key]" value="<?php echo htmlspecialchars((string) $value('embedding_api_key'), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                                        <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_API_KEY_DESC'); ?></p>
                                    </div>
                                </div>

                                <div class="dc-field">
                                    <label class="dc-label" for="dcaichat-embedding-prefix"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_PREFIX'); ?></label>
                                    <input class="dc-input" type="text" id="dcaichat-embedding-prefix" name="jform[params][embedding_prefix]" value="<?php echo htmlspecialchars((string) $value('embedding_prefix'), ENT_QUOTES, 'UTF-8'); ?>">
                                    <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_EMBEDDING_PREFIX_DESC'); ?></p>
                                </div>

                                <div class="dc-actions">
                                    <button type="submit" name="task" value="settings.testembedding" class="dc-btn dc-btn--light dc-btn--ghost-dark" data-dca-test="embedding">
                                        <i class="fa fa-plug" aria-hidden="true"></i> <?php echo Text::_('COM_DCAICHAT_TEST_EMBEDDING'); ?>
                                    </button>
                                    <div class="dcaichat-test-result" data-dca-test-result="embedding" role="status" aria-live="polite"></div>
                                </div>
                            </div>
                        </div>

                        <div id="dcaichat-tab-retrieval" class="dc-tab-panel" role="tabpanel">
                            <div class="dc-section-card dc-section">
                                <div class="dc-section-card__head">
                                    <span class="dc-section-card__icon"><i class="fa fa-sliders" aria-hidden="true"></i></span>
                                    <div>
                                        <h3 class="dc-section-card__title"><?php echo Text::_('COM_DCAICHAT_SECTION_RETRIEVAL'); ?></h3>
                                        <p class="dc-section-card__sub"><?php echo Text::_('COM_DCAICHAT_SECTION_RETRIEVAL_SUB'); ?></p>
                                    </div>
                                </div>

                                <div class="dc-row dc-row--2">
                                    <?php
                                    $numbers = [
                                        'top'              => ['min' => 1, 'max' => 3, 'step' => 1, 'default' => '3'],
                                        'min_score'        => ['min' => 0, 'max' => 100, 'step' => 1, 'default' => '35'],
                                        'max_chars'        => ['min' => 200, 'max' => 8000, 'step' => 1, 'default' => '1500'],
                                        'answer_chars'     => ['min' => 120, 'max' => 2000, 'step' => 1, 'default' => '700'],
                                        'vector_max_chars' => ['min' => 1000, 'max' => 20000, 'step' => 1, 'default' => '6000'],
                                        'timeout'          => ['min' => 10, 'max' => 120, 'step' => 1, 'default' => '45'],
                                        'cache_ttl'        => ['min' => 0, 'max' => 86400, 'step' => 1, 'default' => '600'],
                                        'rate_limit'       => ['min' => 0, 'max' => 60, 'step' => 1, 'default' => '5'],
                                    ];
                                    ?>
                                    <?php foreach ($numbers as $key => $meta) : ?>
                                        <div class="dc-field">
                                            <label class="dc-label" for="dcaichat-<?php echo $key; ?>"><?php echo Text::_('COM_DCAICHAT_FIELD_' . strtoupper($key)); ?></label>
                                            <input class="dc-input" type="number"
                                                   id="dcaichat-<?php echo $key; ?>"
                                                   name="jform[params][<?php echo $key; ?>]"
                                                   min="<?php echo $meta['min']; ?>"
                                                   max="<?php echo $meta['max']; ?>"
                                                   step="<?php echo $meta['step']; ?>"
                                                   value="<?php echo htmlspecialchars((string) $value($key, $meta['default']), ENT_QUOTES, 'UTF-8'); ?>">
                                            <p class="dc-hint"><?php echo Text::_('COM_DCAICHAT_FIELD_' . strtoupper($key) . '_DESC'); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="dc-actions">
                            <button type="submit" name="task" value="settings.apply" class="dc-btn dc-btn--primary">
                                <i class="fa fa-save" aria-hidden="true"></i> <?php echo Text::_('COM_DCAICHAT_SAVE_SETTINGS'); ?>
                            </button>
                            <button type="submit" name="task" value="settings.save" class="dc-btn dc-btn--light dc-btn--ghost-dark">
                                <i class="fa fa-check" aria-hidden="true"></i> <?php echo Text::_('COM_DCAICHAT_SAVE_AND_CLOSE'); ?>
                            </button>
                            <a class="dc-btn dc-btn--light dc-btn--ghost-dark" href="<?php echo DcaichatHelper::dashboardUrl(); ?>">
                                <?php echo Text::_('JCANCEL'); ?>
                            </a>
                        </div>
                    </div>

                    <?php echo HTMLHelper::_('form.token'); ?>
                </form>
            </div>
        </div>
    </div>
</div>
