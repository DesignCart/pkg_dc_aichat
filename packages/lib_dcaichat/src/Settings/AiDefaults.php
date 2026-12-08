<?php
/**
 * Design Cart AI Chat — provider catalogue and defaults.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Settings;

defined('_JEXEC') or die;

/**
 * Provider metadata shared by the component settings screen and the library.
 */
final class AiDefaults
{
    /**
     * All providers supported by the chat client.
     *
     * `kind` is either `openai` (OpenAI-compatible chat/completions) or
     * `anthropic` (native Messages API). Providers without an embeddings
     * endpoint cannot be used for vectorisation.
     */
    public static function providers(): array
    {
        return [
            'openai' => [
                'id'                 => 'openai',
                'name'               => 'OpenAI (ChatGPT)',
                'kind'               => 'openai',
                'endpoint'           => 'https://api.openai.com/v1/chat/completions',
                'models'             => ['gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini', 'gpt-4.1'],
                'embedding_endpoint' => 'https://api.openai.com/v1/embeddings',
                'embedding_model'    => 'text-embedding-3-small',
                'embedding_models'   => ['text-embedding-3-small', 'text-embedding-3-large'],
                'embeddings'         => true,
            ],
            'gemini' => [
                'id'                 => 'gemini',
                'name'               => 'Google Gemini',
                'kind'               => 'openai',
                'endpoint'           => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
                'models'             => ['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash'],
                'embedding_endpoint' => 'https://generativelanguage.googleapis.com/v1beta/openai/embeddings',
                'embedding_model'    => 'text-embedding-004',
                'embedding_models'   => ['text-embedding-004'],
                'embeddings'         => true,
            ],
            'anthropic' => [
                'id'                 => 'anthropic',
                'name'               => 'Anthropic (Claude)',
                'kind'               => 'anthropic',
                'endpoint'           => 'https://api.anthropic.com/v1/messages',
                'models'             => ['claude-sonnet-4-5', 'claude-3-5-haiku-latest', 'claude-opus-4-5'],
                'embedding_endpoint' => '',
                'embedding_model'    => '',
                'embedding_models'   => [],
                'embeddings'         => false,
            ],
            'deepseek' => [
                'id'                 => 'deepseek',
                'name'               => 'DeepSeek',
                'kind'               => 'openai',
                'endpoint'           => 'https://api.deepseek.com/chat/completions',
                'models'             => ['deepseek-chat', 'deepseek-reasoner'],
                'embedding_endpoint' => '',
                'embedding_model'    => '',
                'embedding_models'   => [],
                'embeddings'         => false,
            ],
            'groq' => [
                'id'                 => 'groq',
                'name'               => 'Groq',
                'kind'               => 'openai',
                'endpoint'           => 'https://api.groq.com/openai/v1/chat/completions',
                'models'             => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant'],
                'embedding_endpoint' => '',
                'embedding_model'    => '',
                'embedding_models'   => [],
                'embeddings'         => false,
            ],
            'openrouter' => [
                'id'                 => 'openrouter',
                'name'               => 'OpenRouter',
                'kind'               => 'openai',
                'endpoint'           => 'https://openrouter.ai/api/v1/chat/completions',
                'models'             => ['openai/gpt-4o-mini', 'google/gemini-2.5-flash', 'anthropic/claude-sonnet-4'],
                'embedding_endpoint' => '',
                'embedding_model'    => '',
                'embedding_models'   => [],
                'embeddings'         => false,
            ],
            'custom' => [
                'id'                 => 'custom',
                'name'               => 'Własny (OpenAI-compatible)',
                'kind'               => 'openai',
                'endpoint'           => '',
                'models'             => [],
                'embedding_endpoint' => '',
                'embedding_model'    => '',
                'embedding_models'   => [],
                'embeddings'         => true,
            ],
        ];
    }

    public static function provider(string $id): array
    {
        $providers = self::providers();

        return $providers[$id] ?? $providers['openai'];
    }

    /**
     * Providers that can actually build embeddings.
     */
    public static function embeddingProviders(): array
    {
        $out = [];

        foreach (self::providers() as $id => $provider) {
            if (!empty($provider['embeddings'])) {
                $out[$id] = $provider;
            }
        }

        return $out;
    }

    public static function defaultChat(): array
    {
        return [
            'chat_provider' => 'openai',
            'chat_api_key'  => '',
            'chat_endpoint' => 'https://api.openai.com/v1/chat/completions',
            'chat_model'    => 'gpt-4o-mini',
        ];
    }

    public static function defaultEmbedding(): array
    {
        return [
            'embedding_same'     => 1,
            'embedding_provider' => 'openai',
            'embedding_api_key'  => '',
            'embedding_endpoint' => 'https://api.openai.com/v1/embeddings',
            'embedding_model'    => 'text-embedding-3-small',
            'embedding_prefix'   => '',
        ];
    }

    public static function defaultSystemPrompt(): string
    {
        $fallback = 'You are a factual website assistant. Answer only from the supplied context. '
            . 'If the context does not contain the answer, set "unknown": true and do not guess. '
            . 'Answer in the language of the user question. Be concise and factual, without marketing. '
            . 'Do not invent facts, prices, dates or data that are not in the context.';

        try {
            $lang = \Joomla\CMS\Factory::getLanguage();
            $lang->load('lib_dcaichat', JPATH_SITE);
            $text = \Joomla\CMS\Language\Text::_('LIB_DCAICHAT_DEFAULT_SYSTEM_PROMPT');

            return $text !== 'LIB_DCAICHAT_DEFAULT_SYSTEM_PROMPT' ? $text : $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
}
