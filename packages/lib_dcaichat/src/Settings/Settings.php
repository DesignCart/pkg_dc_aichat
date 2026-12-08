<?php
/**
 * Design Cart AI Chat — normalised settings object.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Settings;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Reads and normalises com_dcaichat options. All defaults live here, so the
 * component, module, plugin, CLI and the settings preview share one source.
 */
final class Settings
{
    private array $data;

    public function __construct(?array $data = null)
    {
        $defaults = self::defaults();
        $stored   = $data === null ? self::stored() : $data;
        $this->data = array_merge($defaults, is_array($stored) ? $stored : []);
        $this->normalise();
    }

    public static function defaults(): array
    {
        return array_merge(
            [
                'enabled'        => 1,
                'auto_vectorize' => 0,
                'system_prompt'  => AiDefaults::defaultSystemPrompt(),
                'top'            => 3,
                'min_score'      => 35,
                'max_chars'      => 1500,
                'answer_chars'   => 700,
                'cache_ttl'      => 600,
                'rate_limit'     => 5,
                'timeout'        => 45,
                'vector_max_chars' => 6000,
                'unknown_text'   => self::t('LIB_DCAICHAT_DEFAULT_UNKNOWN', 'Sorry, I could not find an answer in the site content.'),
                'contact_url'    => '',
                'contact_label'  => self::t('LIB_DCAICHAT_DEFAULT_CONTACT_LABEL', 'Contact us'),
                'contact_pages'  => [],
                'show_sources'   => 1,
                'save_chats'     => 1,
                'history_turns'  => 6,
            ],
            AiDefaults::defaultChat(),
            AiDefaults::defaultEmbedding()
        );
    }

    private static function t(string $key, string $fallback): string
    {
        try {
            Factory::getLanguage()->load('lib_dcaichat', JPATH_SITE);
            $text = Text::_($key);

            return $text !== $key ? $text : $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    private static function stored(): array
    {
        try {
            return (array) ComponentHelper::getParams('com_dcaichat')->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function normalise(): void
    {
        $providers = AiDefaults::providers();

        if (!isset($providers[(string) $this->data['chat_provider']])) {
            $this->data['chat_provider'] = 'openai';
        }

        if (!isset(AiDefaults::embeddingProviders()[(string) $this->data['embedding_provider']])) {
            $this->data['embedding_provider'] = 'openai';
        }

        $this->data['enabled']        = (int) !empty($this->data['enabled']);
        $this->data['auto_vectorize'] = (int) !empty($this->data['auto_vectorize']);
        $this->data['show_sources']   = (int) !empty($this->data['show_sources']);
        $this->data['save_chats']     = (int) !empty($this->data['save_chats']);
        $this->data['history_turns']  = max(0, min(20, (int) $this->data['history_turns']));
        $this->data['embedding_same'] = (int) !empty($this->data['embedding_same']);
        $this->data['top']            = max(1, min(3, (int) $this->data['top']));
        $this->data['min_score']      = max(0, min(100, (int) $this->data['min_score']));
        $this->data['max_chars']      = max(200, min(8000, (int) $this->data['max_chars']));
        $this->data['answer_chars']   = max(120, min(2000, (int) $this->data['answer_chars']));
        $this->data['cache_ttl']      = max(0, (int) $this->data['cache_ttl']);
        $this->data['rate_limit']     = max(0, (int) $this->data['rate_limit']);
        $this->data['timeout']        = max(10, min(120, (int) $this->data['timeout']));
        $this->data['vector_max_chars'] = max(1000, min(20000, (int) $this->data['vector_max_chars']));

        $this->data['chat_provider']    = (string) $this->data['chat_provider'];
        $this->data['chat_api_key']     = trim((string) $this->data['chat_api_key']);
        $this->data['chat_endpoint']    = trim((string) $this->data['chat_endpoint']);
        $this->data['chat_model']       = trim((string) $this->data['chat_model']);
        $this->data['embedding_provider'] = (string) $this->data['embedding_provider'];
        $this->data['embedding_api_key']  = trim((string) $this->data['embedding_api_key']);
        $this->data['embedding_endpoint'] = trim((string) $this->data['embedding_endpoint']);
        $this->data['embedding_model']    = trim((string) $this->data['embedding_model']);
        $this->data['embedding_prefix']   = trim(preg_replace('/\s+/u', ' ', (string) $this->data['embedding_prefix']));
        $this->data['unknown_text']       = trim((string) $this->data['unknown_text']);
        $this->data['contact_label']      = trim((string) $this->data['contact_label']);
        $this->data['contact_url']        = trim((string) $this->data['contact_url']);

        $pages = [];

        if (is_array($this->data['contact_pages'])) {
            foreach ($this->data['contact_pages'] as $lang => $id) {
                $lang = preg_replace('/[^a-z0-9_\-*]/i', '', (string) $lang);
                $id   = (int) $id;

                if ($lang !== '' && $id > 0) {
                    $pages[$lang] = $id;
                }
            }
        }

        $this->data['contact_pages'] = $pages;
        $this->data['system_prompt']      = trim((string) $this->data['system_prompt']);

        if ($this->data['chat_endpoint'] === '') {
            $this->data['chat_endpoint'] = AiDefaults::provider($this->data['chat_provider'])['endpoint'];
        }

        if ($this->data['chat_model'] === '') {
            $models = AiDefaults::provider($this->data['chat_provider'])['models'];
            $this->data['chat_model'] = (string) ($models[0] ?? '');
        }

        if ($this->data['system_prompt'] === '') {
            $this->data['system_prompt'] = AiDefaults::defaultSystemPrompt();
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->data;
    }

    public function chatEnabled(): bool
    {
        return !empty($this->data['enabled']);
    }

    public function autoVectorize(): bool
    {
        return !empty($this->data['auto_vectorize']);
    }

    /**
     * Chat API configuration used by AiClient.
     */
    public function chatConfig(): array
    {
        return [
            'provider' => $this->data['chat_provider'],
            'api_key'  => $this->data['chat_api_key'],
            'endpoint' => $this->data['chat_endpoint'],
            'model'    => $this->data['chat_model'],
        ];
    }

    /**
     * Embedding API configuration. When "same provider" is enabled, the chat
     * provider and key are reused, while model/endpoint stay independently
     * configurable (quality and cost differ between chat and embeddings).
     */
    public function embeddingConfig(): array
    {
        $same       = !empty($this->data['embedding_same']);
        $providerId = $same ? $this->data['chat_provider'] : $this->data['embedding_provider'];
        $meta       = AiDefaults::provider($providerId);
        $apiKey     = $same ? $this->data['chat_api_key'] : $this->data['embedding_api_key'];

        if ($apiKey === '') {
            $apiKey = $this->data['chat_api_key'];
        }

        $model = $this->data['embedding_model'];
        if ($model === '') {
            $model = $same ? (string) $meta['embedding_model'] : 'text-embedding-3-small';
        }

        $endpoint = $this->data['embedding_endpoint'];
        if ($endpoint === '') {
            $endpoint = (string) $meta['embedding_endpoint'];
        }

        if ($endpoint === '' && $same) {
            $endpoint = $this->deriveEmbeddingEndpoint($this->data['chat_endpoint']);
        }

        return [
            'provider' => $providerId,
            'kind'     => (string) $meta['kind'],
            'api_key'  => $apiKey,
            'endpoint' => $endpoint,
            'model'    => $model,
            'prefix'   => $this->data['embedding_prefix'],
        ];
    }

    private function deriveEmbeddingEndpoint(string $chatEndpoint): string
    {
        $chatEndpoint = trim($chatEndpoint);

        if ($chatEndpoint === '') {
            return '';
        }

        if (preg_match('#/chat/completions/?$#', $chatEndpoint)) {
            return (string) preg_replace('#/chat/completions/?$#', '/embeddings', $chatEndpoint);
        }

        return rtrim($chatEndpoint, '/') . '/embeddings';
    }

    public function minScore(): float
    {
        return ((int) $this->data['min_score']) / 100;
    }
}
