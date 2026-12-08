<?php
/**
 * Design Cart AI Chat — OpenAI-compatible and Anthropic API client.
 *
 * @copyright  (C) 2026 Design Cart / Paweł Nosko
 * @license    GNU General Public License version 2 or later
 */

namespace DesignCart\Library\Dcaichat\Ai;

defined('_JEXEC') or die;

use DesignCart\Library\Dcaichat\Settings\AiDefaults;

/**
 * Small dependency-free HTTP client for chat completions and embeddings.
 * It intentionally returns false on every failure and exposes the reason via
 * lastError(), so callers can map errors to friendly front-end messages.
 */
final class AiClient
{
    private string $error = '';

    private int $httpCode = 0;

    public function lastError(): string
    {
        return $this->error;
    }

    public function lastHttpCode(): int
    {
        return $this->httpCode;
    }

    /**
     * @param array $config provider, api_key, endpoint, model
     * @param array $messages list of {role, content}
     */
    public function chat(array $config, array $messages, array $opts = []): string|false
    {
        $this->reset();
        $meta = AiDefaults::provider((string) ($config['provider'] ?? 'openai'));

        if (trim((string) ($config['api_key'] ?? '')) === '') {
            $this->error = 'missing_key';
            return false;
        }

        $endpoint = trim((string) ($config['endpoint'] ?? '')) ?: (string) $meta['endpoint'];
        $model    = trim((string) ($config['model'] ?? '')) ?: (string) ($meta['models'][0] ?? '');

        if (!filter_var($endpoint, FILTER_VALIDATE_URL)) {
            $this->error = 'bad_endpoint';
            return false;
        }

        if ($model === '') {
            $this->error = 'bad_model';
            return false;
        }

        $timeout     = max(10, (int) ($opts['timeout'] ?? 45));
        $temperature = (float) ($opts['temperature'] ?? 0.2);
        $maxTokens   = max(64, (int) ($opts['max_tokens'] ?? 900));

        if (($meta['kind'] ?? 'openai') === 'anthropic') {
            $system = '';
            $wire   = [];

            foreach ($messages as $message) {
                $role    = (string) ($message['role'] ?? 'user');
                $content = (string) ($message['content'] ?? '');

                if ($role === 'system') {
                    $system .= ($system === '' ? '' : "\n\n") . $content;
                    continue;
                }

                $wire[] = [
                    'role'    => $role === 'assistant' ? 'assistant' : 'user',
                    'content' => $content,
                ];
            }

            $body = [
                'model'       => $model,
                'max_tokens'  => $maxTokens,
                'temperature' => $temperature,
                'messages'    => $wire,
            ];

            if ($system !== '') {
                $body['system'] = $system;
            }

            $result = $this->requestWithRetry($endpoint, [
                'x-api-key'         => (string) $config['api_key'],
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ], $body, $timeout);
        } else {
            $body = [
                'model'       => $model,
                'temperature' => $temperature,
                'max_tokens'  => $maxTokens,
                'messages'    => $messages,
            ];

            $result = $this->requestWithRetry($endpoint, [
                'Authorization' => 'Bearer ' . (string) $config['api_key'],
                'Content-Type'  => 'application/json',
            ], $body, $timeout);
        }

        if ($result === false) {
            return false;
        }

        [$code, $raw] = $result;
        $data = json_decode($raw, true);

        if ($code < 200 || $code >= 300) {
            $this->error = $this->extractError($data, $code);
            return false;
        }

        $content = '';

        if (is_array($data)) {
            if (!empty($data['choices'][0]['message']['content'])) {
                $content = (string) $data['choices'][0]['message']['content'];
            } elseif (!empty($data['content'][0]['text'])) {
                $content = (string) $data['content'][0]['text'];
            }
        }

        if (trim($content) === '') {
            $this->error = 'empty';
            return false;
        }

        return $content;
    }

    /**
     * @return array|false A list of floats or false.
     */
    public function embeddings(array $config, string $text, array $opts = []): array|false
    {
        $this->reset();
        $meta = AiDefaults::provider((string) ($config['provider'] ?? 'openai'));

        if (($meta['kind'] ?? 'openai') === 'anthropic' || empty($meta['embeddings'])) {
            $this->error = 'unsupported_embeddings';
            return false;
        }

        $apiKey   = trim((string) ($config['api_key'] ?? ''));
        $endpoint = trim((string) ($config['endpoint'] ?? '')) ?: (string) $meta['embedding_endpoint'];
        $model    = trim((string) ($config['model'] ?? '')) ?: (string) $meta['embedding_model'];

        if ($apiKey === '') {
            $this->error = 'missing_key';
            return false;
        }

        if ($model === '') {
            $this->error = 'bad_model';
            return false;
        }

        if (!filter_var($endpoint, FILTER_VALIDATE_URL)) {
            $this->error = 'bad_endpoint';
            return false;
        }

        $timeout = max(10, (int) ($opts['timeout'] ?? 60));
        $result  = $this->requestWithRetry($endpoint, [
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type'  => 'application/json',
        ], [
            'model' => $model,
            'input' => $text,
        ], $timeout);

        if ($result === false) {
            return false;
        }

        [$code, $raw] = $result;
        $data = json_decode($raw, true);

        if ($code < 200 || $code >= 300) {
            $this->error = $this->extractError($data, $code);
            return false;
        }

        $vector = $data['data'][0]['embedding'] ?? null;

        if (!is_array($vector) || $vector === []) {
            $this->error = 'empty';
            return false;
        }

        return array_map('floatval', $vector);
    }

    public function testChat(array $config): bool
    {
        $answer = $this->chat($config, [
            ['role' => 'user', 'content' => 'Reply with exactly: OK'],
        ], ['timeout' => 20, 'max_tokens' => 16, 'temperature' => 0]);

        return is_string($answer) && trim($answer) !== '';
    }

    public function testEmbeddings(array $config): bool
    {
        $vector = $this->embeddings($config, 'Connection test', ['timeout' => 20]);

        return is_array($vector) && $vector !== [];
    }

    private function reset(): void
    {
        $this->error    = '';
        $this->httpCode = 0;
    }

    private function extractError(mixed $data, int $code): string
    {
        if (is_array($data)) {
            if (!empty($data['error']['message'])) {
                return (string) $data['error']['message'];
            }

            if (!empty($data['error']['type'])) {
                return (string) $data['error']['type'];
            }

            if (!empty($data['message'])) {
                return (string) $data['message'];
            }
        }

        return 'http_' . $code;
    }

    /**
     * @return array{0:int,1:string}|false
     */
    /**
     * Retries transient failures once (network error, HTTP 429/5xx).
     * Authentication and validation errors are returned immediately.
     *
     * @return array{0:int,1:string}|false
     */
    private function requestWithRetry(string $url, array $headers, array $body, int $timeout): array|false
    {
        $attempt = 0;

        do {
            $attempt++;
            $result = $this->request($url, $headers, $body, $timeout);

            if ($result === false) {
                if ($attempt < 2) {
                    usleep(350000);
                    continue;
                }

                return false;
            }

            $code = (int) $result[0];

            if (($code === 429 || $code >= 500) && $attempt < 2) {
                usleep(500000);
                continue;
            }

            return $result;
        } while ($attempt < 2);

        return false;
    }

    private function request(string $url, array $headers, array $body, int $timeout): array|false
    {
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            $payload = json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        if ($payload === false) {
            $this->error = 'json_encode';
            return false;
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => $this->headerLines($headers),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $raw  = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err  = curl_error($ch);
            curl_close($ch);

            if ($raw === false) {
                $this->error = $err !== '' ? $err : 'http_error';
                return false;
            }

            $this->httpCode = $code;

            return [$code, (string) $raw];
        }

        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", $this->headerLines($headers)),
                'content'       => $payload,
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);

        if ($raw === false) {
            $this->error = 'http_error';
            return false;
        }

        $code = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $code = (int) $m[1];
            }
        }

        $this->httpCode = $code;

        return [$code, (string) $raw];
    }

    private function headerLines(array $headers): array
    {
        $lines = [];

        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return $lines;
    }
}
